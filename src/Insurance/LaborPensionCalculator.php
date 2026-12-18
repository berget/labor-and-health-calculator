<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Result\Line;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Monthly contributions under the new labor pension system.
 *
 * Per the Enforcement Rules of the Labor Pension Act, article 22, a month counts as 30 days and the
 * total contributed for one worker is rounded half up to whole dollars. The total is rounded once;
 * the employer part is rounded on its own and the voluntary part is the remainder, so the two parts
 * always add up to the total.
 */
final class LaborPensionCalculator
{
    private const ITEM = 'labor_pension';
    private const DAYS_IN_MONTH = 30;
    private const PERMILLE = 1000;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    public function contributionWageFor(int $monthlyWage, DateTimeImmutable $date): Money
    {
        if ($monthlyWage <= 0) {
            throw new InvalidInput('Monthly wage must be positive');
        }

        $grades = RuleValues::gradeCeilings($this->rules->resolve(self::ITEM, $date), 'grades');

        return Money::of(RuleValues::gradeFor($grades, $monthlyWage));
    }

    /**
     * @param int $employerRatePermille 60 means 6.0%; anything below the legal minimum counts as the minimum
     * @param int $voluntaryRatePermille the worker's own contribution, 0 up to the legal maximum
     */
    public function calculate(
        int $monthlyWage,
        DateTimeImmutable $date,
        int $contributionDays = self::DAYS_IN_MONTH,
        int $employerRatePermille = 60,
        int $voluntaryRatePermille = 0,
    ): LaborPensionResult {
        if ($contributionDays < 1 || $contributionDays > self::DAYS_IN_MONTH) {
            throw new InvalidInput(sprintf('Contribution days must be between 1 and %d', self::DAYS_IN_MONTH));
        }
        if ($employerRatePermille < 0 || $employerRatePermille > self::PERMILLE) {
            throw new InvalidInput('Employer rate must be between 0 and 1000 per mille');
        }

        $wage = $this->contributionWageFor($monthlyWage, $date);
        $rule = $this->rules->resolve(self::ITEM, $date);
        if ($voluntaryRatePermille < 0 || $voluntaryRatePermille > RuleValues::int($rule, 'voluntary_max_rate_permille')) {
            throw new InvalidInput('Voluntary rate is outside the allowed range');
        }
        $employerRate = max($employerRatePermille, RuleValues::int($rule, 'employer_min_rate_permille'));

        $total = $wage->timesRatio($this->monthly($employerRate + $voluntaryRatePermille, $contributionDays), Rounding::Nearest);
        $employer = $wage->timesRatio($this->monthly($employerRate, $contributionDays), Rounding::Nearest);
        $voluntary = $total->minus($employer);

        return new LaborPensionResult(
            $wage,
            $employer,
            $voluntary,
            $total,
            [new Line('雇主提繳', $employer), new Line('勞工自願提繳', $voluntary)],
            [$rule->reference()]
        );
    }

    private function monthly(int $ratePermille, int $days): Ratio
    {
        return Ratio::of($ratePermille * $days, self::PERMILLE * self::DAYS_IN_MONTH);
    }
}
