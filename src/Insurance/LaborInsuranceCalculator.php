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
 * Monthly labor insurance (ordinary accident) and employment insurance premiums.
 *
 * Each premium component is prorated by insured days, multiplied by its rate and share, and rounded
 * to whole dollars on its own; the components are then added. This reproduces every cell of the
 * official sharing tables.
 */
final class LaborInsuranceCalculator
{
    private const ITEM = 'labor_insurance';
    private const DAYS_IN_MONTH = 30;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /**
     * Maps a monthly salary onto the insured salary grade for a regular employee.
     */
    public function insuredSalaryFor(int $monthlySalary, DateTimeImmutable $date): Money
    {
        if ($monthlySalary <= 0) {
            throw new InvalidInput('Monthly salary must be positive');
        }

        $rule = $this->rules->resolve(self::ITEM, $date);
        $grades = RuleValues::intList($rule, 'standard_grades');
        foreach ($grades as $grade) {
            if ($monthlySalary <= $grade) {
                return Money::of($grade);
            }
        }

        return Money::of($grades[array_key_last($grades)]);
    }

    public function calculate(LaborInsuranceInput $input): LaborInsuranceResult
    {
        $insuredSalary = $this->insuredSalaryFor($input->monthlySalary, $input->date);

        return $this->calculateForInsuredSalary(
            $insuredSalary->amount(),
            $input->date,
            $input->insuredDays,
            $input->employmentInsured
        );
    }

    /**
     * For callers who already know the insured salary, such as part-time workers or trainees
     * whose grade is below the regular ladder. The salary must be a grade in the rule's table.
     */
    public function calculateForInsuredSalary(
        int $insuredSalary,
        DateTimeImmutable $date,
        int $insuredDays = self::DAYS_IN_MONTH,
        bool $employmentInsured = true,
    ): LaborInsuranceResult {
        if ($insuredDays < 1 || $insuredDays > self::DAYS_IN_MONTH) {
            throw new InvalidInput(sprintf('Insured days must be between 1 and %d', self::DAYS_IN_MONTH));
        }

        $rule = $this->rules->resolve(self::ITEM, $date);
        if (!in_array($insuredSalary, RuleValues::intList($rule, 'all_grades'), true)) {
            throw new InvalidInput(sprintf('%d is not an insured salary grade on %s', $insuredSalary, $date->format('Y-m-d')));
        }

        $employeeShare = RuleValues::ratio($rule, 'employee_share');
        $employerShare = RuleValues::ratio($rule, 'employer_share');
        $proration = Ratio::of($insuredDays, self::DAYS_IN_MONTH);
        $salary = Money::of($insuredSalary);

        $components = [['普通事故保險費', RuleValues::ratio($rule, 'ordinary_rate')]];
        if ($employmentInsured) {
            $components[] = ['就業保險費', RuleValues::ratio($rule, 'employment_rate')];
        }

        $lines = [];
        $employee = Money::zero();
        $employer = Money::zero();
        foreach ($components as [$label, $rate]) {
            $monthly = $rate->times($proration);
            $employeePart = $salary->timesRatio($monthly->times($employeeShare), Rounding::Nearest);
            $employerPart = $salary->timesRatio($monthly->times($employerShare), Rounding::Nearest);
            $lines[] = new Line($label . '（本人）', $employeePart);
            $lines[] = new Line($label . '（單位）', $employerPart);
            $employee = $employee->plus($employeePart);
            $employer = $employer->plus($employerPart);
        }

        return new LaborInsuranceResult($salary, $employee, $employer, $lines, [$rule->reference()]);
    }
}
