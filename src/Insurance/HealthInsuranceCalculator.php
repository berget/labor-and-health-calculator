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
 * Monthly National Health Insurance premiums for an employee.
 *
 * The employee's own share is rounded to whole dollars first and then multiplied by the head count
 * (the employee plus up to the capped number of dependents). The employer and government shares
 * are scaled by one plus the average number of dependents. This matches every row of the official
 * burden table.
 */
final class HealthInsuranceCalculator
{
    private const ITEM = 'health_insurance';

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    public function insuredAmountFor(int $monthlySalary, DateTimeImmutable $date): Money
    {
        if ($monthlySalary <= 0) {
            throw new InvalidInput('Monthly salary must be positive');
        }

        $grades = RuleValues::gradeCeilings($this->rules->resolve(self::ITEM, $date), 'grades');
        foreach ($grades as [$amount, $ceiling]) {
            if ($ceiling === null || $monthlySalary <= $ceiling) {
                return Money::of($amount);
            }
        }

        return Money::of($grades[array_key_last($grades)][0]);
    }

    public function calculate(int $monthlySalary, DateTimeImmutable $date, int $dependents = 0): HealthInsuranceResult
    {
        return $this->calculateForInsuredAmount($this->insuredAmountFor($monthlySalary, $date)->amount(), $date, $dependents);
    }

    /**
     * For callers who already know the insured amount. It must be a grade in the rule's table.
     */
    public function calculateForInsuredAmount(int $insuredAmount, DateTimeImmutable $date, int $dependents = 0): HealthInsuranceResult
    {
        if ($dependents < 0) {
            throw new InvalidInput('Dependents must not be negative');
        }

        $rule = $this->rules->resolve(self::ITEM, $date);
        $known = false;
        foreach (RuleValues::gradeCeilings($rule, 'grades') as [$amount]) {
            if ($amount === $insuredAmount) {
                $known = true;
                break;
            }
        }
        if (!$known) {
            throw new InvalidInput(sprintf('%d is not a health insurance grade on %s', $insuredAmount, $date->format('Y-m-d')));
        }

        $rate = RuleValues::ratio($rule, 'premium_rate');
        $unitScale = Ratio::of(1)->plus(RuleValues::ratio($rule, 'average_dependents'));
        $salary = Money::of($insuredAmount);

        $heads = 1 + min($dependents, RuleValues::int($rule, 'dependents_cap'));
        $employee = $salary->timesRatio($rate->times(RuleValues::ratio($rule, 'employee_share')), Rounding::Nearest)->times($heads);
        $employer = $salary->timesRatio($rate->times(RuleValues::ratio($rule, 'employer_share'))->times($unitScale), Rounding::Nearest);
        $government = $salary->timesRatio($rate->times(RuleValues::ratio($rule, 'government_share'))->times($unitScale), Rounding::Nearest);

        return new HealthInsuranceResult(
            $salary,
            $employee,
            $employer,
            $government,
            [new Line('本人及眷屬', $employee), new Line('投保單位', $employer), new Line('政府補助', $government)],
            [$rule->reference()]
        );
    }
}
