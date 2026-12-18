<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Retirement pay under Labor Standards Act article 55 (the old system).
 *
 * Whether the worker meets the age and service conditions for retirement is not checked.
 */
final class LaborStandardsRetirementCalculator
{
    private const ITEM = 'labor_standards_retirement';

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /**
     * @param Ratio $averageWagePerDay from AverageWageCalculator; a month's average wage is 30 times this
     * @param bool $dutyRelatedDisability the worker is forced to retire by a disability caused by performing duties
     */
    public function pension(
        DateTimeImmutable $hireDate,
        DateTimeImmutable $lastWorkDay,
        Ratio $averageWagePerDay,
        PensionScheme $scheme,
        bool $dutyRelatedDisability = false,
        Rounding $rounding = Rounding::Ceiling,
    ): PensionResult {
        if ($lastWorkDay < $hireDate) {
            throw new InvalidInput('The last day of work must not be before the hire date');
        }
        if ($averageWagePerDay->compareTo(Ratio::of(0)) < 0) {
            throw new InvalidInput('The average wage must not be negative');
        }

        $rule = $this->rules->resolve(self::ITEM, $lastWorkDay);
        [$oldService] = $scheme->split($hireDate, $lastWorkDay->modify('+1 day'));
        $monthly = $averageWagePerDay->times(Ratio::of(RuleValues::int($rule, 'days_per_month')));

        if ($oldService === null) {
            return new PensionResult(null, Ratio::of(0), Money::of(0), false, [$rule->reference()]);
        }

        $bases = $this->bases($rule->values(), $oldService, $rule->item());
        $payable = $bases;
        if ($dutyRelatedDisability) {
            $increase = $rule->values()['disability_increase'] ?? null;
            if (!is_array($increase) || !is_int($increase[0] ?? null) || !is_int($increase[1] ?? null)) {
                throw new InvalidInput(sprintf('Rule "%s" has no disability increase', $rule->item()));
            }
            $payable = $bases->times(Ratio::of(1)->plus(Ratio::of($increase[0], $increase[1])));
        }

        return new PensionResult(
            $oldService,
            $bases,
            Money::of(1)->timesRatio($monthly->times($payable), $rounding),
            $dutyRelatedDisability,
            [$rule->reference()]
        );
    }

    /**
     * @param array<string, mixed> $values
     */
    private function bases(array $values, ServicePeriod $service, string $item): Ratio
    {
        foreach (['half_year_months', 'bases_first_years', 'bases_per_year_first', 'bases_per_year_after', 'max_bases'] as $key) {
            if (!is_int($values[$key] ?? null)) {
                throw new InvalidInput(sprintf('Rule "%s" has no "%s"', $item, $key));
            }
        }
        /** @var array<string, int> $values */

        // Service in half years: a remainder of half_year_months or more is a whole year, a smaller one half a year.
        $halfYears = 2 * $service->years;
        if ($service->months >= $values['half_year_months']) {
            $halfYears += 2;
        } elseif ($service->months > 0 || $service->days > 0) {
            $halfYears += 1;
        }

        $firstHalfYears = 2 * $values['bases_first_years'];
        $inFirst = min($halfYears, $firstHalfYears);
        $inAfter = max(0, $halfYears - $firstHalfYears);
        $bases = Ratio::of($inFirst * $values['bases_per_year_first'] + $inAfter * $values['bases_per_year_after'], 2);
        $max = Ratio::of($values['max_bases']);

        return $bases->compareTo($max) > 0 ? $max : $bases;
    }
}
