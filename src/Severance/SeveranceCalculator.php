<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\Rule;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Notice period, notice pay and severance pay, following the Ministry of Labor's calculators.
 *
 * Service runs from the hire date through the last day of work. Whether the employer may dismiss the worker,
 * and how many days of notice were actually given, are the caller's concern.
 */
final class SeveranceCalculator
{
    private const ITEM = 'severance';

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /**
     * Days of notice required before the contract ends (Labor Standards Act article 16).
     */
    public function noticeDays(DateTimeImmutable $hireDate, DateTimeImmutable $lastWorkDay): int
    {
        $service = $this->service($hireDate, $lastWorkDay);
        $rule = $this->rules->resolve(self::ITEM, $lastWorkDay);
        $tiers = $rule->values()['notice_tiers'] ?? null;
        if (!is_array($tiers)) {
            throw new InvalidInput(sprintf('Rule "%s" has no notice tiers', $rule->item()));
        }

        $days = 0;
        $from = -1;
        foreach ($tiers as $tier) {
            $tierFrom = is_array($tier) ? ($tier[0] ?? null) : null;
            $tierDays = is_array($tier) ? ($tier[1] ?? null) : null;
            if (!is_int($tierFrom) || !is_int($tierDays)) {
                throw new InvalidInput(sprintf('Rule "%s" has an invalid notice tier', $rule->item()));
            }
            if ($tierFrom <= $service->wholeMonths() && $tierFrom > $from) {
                $from = $tierFrom;
                $days = $tierDays;
            }
        }

        return $days;
    }

    /**
     * Pay in place of notice that was not given: the days not given times the higher of one day's wage
     * (monthly wage over 30) and the average wage.
     *
     * @param int $monthlyWage wage for normal working time of the last month before the contract ends
     * @param Ratio $averageWagePerDay
     * @param int $requiredDays days of notice the law requires, see noticeDays()
     * @param int $daysNotGiven days of the required notice that were not given
     */
    public function noticePay(
        int $monthlyWage,
        Ratio $averageWagePerDay,
        int $requiredDays,
        int $daysNotGiven,
        DateTimeImmutable $date,
        Rounding $rounding,
    ): Money {
        if ($monthlyWage <= 0) {
            throw new InvalidInput('Monthly wage must be positive');
        }
        if ($daysNotGiven < 0 || $daysNotGiven > $requiredDays) {
            throw new InvalidInput('Days not given must be between 0 and the required days');
        }
        $this->assertNotNegative($averageWagePerDay);

        $rule = $this->rules->resolve(self::ITEM, $date);
        $oneDay = Ratio::of($monthlyWage, RuleValues::int($rule, 'days_per_month'));
        $perDay = $oneDay->compareTo($averageWagePerDay) >= 0 ? $oneDay : $averageWagePerDay;

        return Money::of(1)->timesRatio($perDay->times(Ratio::of($daysNotGiven)), $rounding);
    }

    /**
     * @param Ratio $averageWagePerDay from AverageWageCalculator; a month's average wage is 30 times this
     */
    public function severance(
        DateTimeImmutable $hireDate,
        DateTimeImmutable $lastWorkDay,
        Ratio $averageWagePerDay,
        PensionScheme $scheme,
        Rounding $rounding = Rounding::Ceiling,
    ): SeveranceResult {
        $this->assertNotNegative($averageWagePerDay);
        $rule = $this->rules->resolve(self::ITEM, $lastWorkDay);
        $monthly = $averageWagePerDay->times(Ratio::of(RuleValues::int($rule, 'days_per_month')));

        [$oldService, $newService] = $scheme->split($hireDate, $this->endExclusive($hireDate, $lastWorkDay));
        $oldBase = $oldService === null ? null : $this->oldBase($rule, $oldService);
        $newBase = $newService === null ? null : $this->newBase($rule, $newService);

        $oldAmount = $oldBase === null ? Money::of(0) : Money::of(1)->timesRatio($monthly->times($oldBase), $rounding);
        $newAmount = $newBase === null ? Money::of(0) : Money::of(1)->timesRatio($monthly->times($newBase), $rounding);

        return new SeveranceResult(
            $oldService,
            $newService,
            $oldBase,
            $newBase,
            $oldAmount,
            $newAmount,
            Money::of($oldAmount->amount() + $newAmount->amount()),
            $monthly,
            [$rule->reference()]
        );
    }

    private function service(DateTimeImmutable $hireDate, DateTimeImmutable $lastWorkDay): ServicePeriod
    {
        return ServicePeriod::between($hireDate, $this->endExclusive($hireDate, $lastWorkDay));
    }

    private function endExclusive(DateTimeImmutable $hireDate, DateTimeImmutable $lastWorkDay): DateTimeImmutable
    {
        if ($lastWorkDay < $hireDate) {
            throw new InvalidInput('The last day of work must not be before the hire date');
        }

        return $lastWorkDay->modify('+1 day');
    }

    /**
     * One month per year; a remainder of any days counts as one more month.
     */
    private function oldBase(Rule $rule, ServicePeriod $service): Ratio
    {
        $values = $rule->values()['old_system'] ?? null;
        $perYear = is_array($values) ? ($values['months_per_year'] ?? null) : null;
        if (!is_int($perYear)) {
            throw new InvalidInput(sprintf('Rule "%s" has no old system settings', $rule->item()));
        }
        $months = $service->wholeMonths() + ($service->days > 0 ? 1 : 0);

        return Ratio::of($months, $perYear);
    }

    /**
     * Half a month per year, counted in 30 day months, up to the cap.
     */
    private function newBase(Rule $rule, ServicePeriod $service): Ratio
    {
        $values = $rule->values()['new_system'] ?? null;
        if (!is_array($values)
            || !is_int($values['year_days'] ?? null)
            || !is_int($values['month_days'] ?? null)
            || !is_int($values['denominator'] ?? null)
            || !is_int($values['cap'] ?? null)
        ) {
            throw new InvalidInput(sprintf('Rule "%s" has no new system settings', $rule->item()));
        }
        $days = $values['year_days'] * $service->years + $values['month_days'] * $service->months + $service->days;
        $base = Ratio::of($days, $values['denominator']);
        $cap = Ratio::of($values['cap']);

        return $base->compareTo($cap) > 0 ? $cap : $base;
    }

    private function assertNotNegative(Ratio $wage): void
    {
        if ($wage->compareTo(Ratio::of(0)) < 0) {
            throw new InvalidInput('The average wage must not be negative');
        }
    }
}
