<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Leave;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\Rule;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Annual leave under the anniversary system (every period counts from the hire date).
 *
 * A period of months or years is complete on the day before the corresponding day of the last month; when that
 * month has no corresponding day it is complete on the last day of the month (Civil Code article 121). The right
 * to the leave starts the day after.
 */
final class AnnualLeaveCalculator
{
    private const ITEM = 'annual_leave';
    private const SIX_MONTHS = 6;
    private const MONTHS_PER_YEAR = 12;
    /** Safety bound on how many yearly milestones are walked. */
    private const MAX_YEARS = 100;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    public function entitlement(DateTimeImmutable $hireDate, DateTimeImmutable $asOf): AnnualLeaveEntitlement
    {
        if ($asOf < $hireDate) {
            throw new InvalidInput('The reference date must not be before the hire date');
        }

        $rule = $this->rules->resolve(self::ITEM, $asOf);
        $latestMonths = 0;
        $latestOn = null;

        $milestones = [self::SIX_MONTHS];
        for ($years = 1; $years <= self::MAX_YEARS; $years++) {
            $milestones[] = $years * self::MONTHS_PER_YEAR;
        }
        foreach ($milestones as $months) {
            $grantedOn = $this->grantDate($hireDate, $months);
            if ($grantedOn > $asOf) {
                break;
            }
            $latestMonths = $months;
            $latestOn = $grantedOn;
        }

        return new AnnualLeaveEntitlement($this->days($rule, $latestMonths), $latestMonths, $latestOn, [$rule->reference()]);
    }

    /**
     * Pay for leave not taken by the end of the year or when the contract ends.
     *
     * @param int $monthlyWage wage for normal working time of the last month before the year ends or the contract ends
     * @param Ratio $unusedDays days not taken; may be fractional
     */
    public function unusedLeavePay(int $monthlyWage, Ratio $unusedDays, DateTimeImmutable $date, Rounding $rounding): Money
    {
        if ($monthlyWage <= 0) {
            throw new InvalidInput('Monthly wage must be positive');
        }
        if ($unusedDays->compareTo(Ratio::of(0)) < 0) {
            throw new InvalidInput('Unused days must not be negative');
        }

        $rule = $this->rules->resolve(self::ITEM, $date);
        $perDay = Ratio::of($monthlyWage, RuleValues::int($rule, 'wage_days_per_month'));

        return Money::of(1)->timesRatio($perDay->times($unusedDays), $rounding);
    }

    private function days(Rule $rule, int $serviceMonths): int
    {
        if ($serviceMonths === 0) {
            return 0;
        }
        if ($serviceMonths === self::SIX_MONTHS) {
            return RuleValues::int($rule, 'six_month_days');
        }

        $years = intdiv($serviceMonths, self::MONTHS_PER_YEAR);
        $values = $rule->values();
        $rows = $values['by_full_years'] ?? null;
        $after = $values['after_ten_years'] ?? null;
        if (!is_array($rows) || !is_array($after)) {
            throw new InvalidInput(sprintf('Rule "%s" has an invalid leave table', $rule->item()));
        }
        $perYear = $after['per_year'] ?? null;
        $cap = $after['max'] ?? null;
        if (!is_int($perYear) || !is_int($cap)) {
            throw new InvalidInput(sprintf('Rule "%s" has an invalid leave cap', $rule->item()));
        }

        // The row with the largest "from" not above the years served; past the last row each year adds $perYear.
        $days = 0;
        $from = 0;
        $lastFrom = 0;
        foreach ($rows as $row) {
            $rowFrom = is_array($row) ? ($row[0] ?? null) : null;
            $rowDays = is_array($row) ? ($row[1] ?? null) : null;
            if (!is_int($rowFrom) || !is_int($rowDays)) {
                throw new InvalidInput(sprintf('Rule "%s" has an invalid leave table row', $rule->item()));
            }
            $lastFrom = max($lastFrom, $rowFrom);
            if ($rowFrom <= $years && $rowFrom >= $from) {
                $from = $rowFrom;
                $days = $rowDays;
            }
        }
        if ($years > $lastFrom) {
            $days += ($years - $lastFrom) * $perYear;
        }

        return min($days, $cap);
    }

    /**
     * The first day of the right: the day after the period of $months months from the hire date is complete.
     */
    private function grantDate(DateTimeImmutable $hireDate, int $months): DateTimeImmutable
    {
        $year = (int) $hireDate->format('Y');
        $month = (int) $hireDate->format('n');
        $day = (int) $hireDate->format('j');

        $total = $year * self::MONTHS_PER_YEAR + ($month - 1) + $months;
        $targetYear = intdiv($total, self::MONTHS_PER_YEAR);
        $targetMonth = $total % self::MONTHS_PER_YEAR + 1;

        $daysInMonth = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $targetYear, $targetMonth)))->format('t');
        if ($day <= $daysInMonth) {
            return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $day));
        }

        // No corresponding day: the period ends on the last day of the month, so the right starts on the 1st after.
        $nextTotal = $total + 1;

        return new DateTimeImmutable(sprintf('%04d-%02d-01', intdiv($nextTotal, self::MONTHS_PER_YEAR), $nextTotal % self::MONTHS_PER_YEAR + 1));
    }
}
