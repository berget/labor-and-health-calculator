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
 * Monthly occupational accident insurance premium, paid entirely by the employer for ordinary employees.
 *
 * The industry rate and the commuting rate depend on the employer and are supplied by the caller.
 * The law does not state a rounding rule or an official premium table, so each rate component is
 * prorated over 30 days and rounded half up on its own, the way labor insurance is. This is an
 * unverified assumption, tracked in issue LH-I08, so the caller may pass another Rounding mode
 * once the insurer's own figures say otherwise.
 */
final class OccupationalAccidentCalculator
{
    private const ITEM = 'occupational_accident';
    private const DAYS_IN_MONTH = 30;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    public function insuredSalaryFor(int $monthlySalary, DateTimeImmutable $date): Money
    {
        if ($monthlySalary <= 0) {
            throw new InvalidInput('Monthly salary must be positive');
        }

        $grades = RuleValues::gradeCeilings($this->rules->resolve(self::ITEM, $date), 'grades');

        return Money::of(RuleValues::gradeFor($grades, $monthlySalary));
    }

    public function calculate(
        int $monthlySalary,
        DateTimeImmutable $date,
        Ratio $industryRate,
        Ratio $commuteRate,
        int $insuredDays = self::DAYS_IN_MONTH,
        Rounding $rounding = Rounding::Nearest,
    ): OccupationalAccidentResult {
        if ($insuredDays < 1 || $insuredDays > self::DAYS_IN_MONTH) {
            throw new InvalidInput(sprintf('Insured days must be between 1 and %d', self::DAYS_IN_MONTH));
        }
        if ($industryRate->compareTo(Ratio::of(0)) < 0 || $commuteRate->compareTo(Ratio::of(0)) < 0) {
            throw new InvalidInput('Premium rates must not be negative');
        }

        $salary = $this->insuredSalaryFor($monthlySalary, $date);
        $proration = Ratio::of($insuredDays, self::DAYS_IN_MONTH);
        $industry = $salary->timesRatio($industryRate->times($proration), $rounding);
        $commute = $salary->timesRatio($commuteRate->times($proration), $rounding);

        return new OccupationalAccidentResult(
            $salary,
            $industry->plus($commute),
            [new Line('行業別災害保險費', $industry), new Line('上下班災害保險費', $commute)],
            [$this->rules->resolve(self::ITEM, $date)->reference()]
        );
    }
}
