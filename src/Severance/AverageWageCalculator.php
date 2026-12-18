<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Average wage under Labor Standards Act article 2, item 4.
 *
 * Wages earned in the six months before the day the event happened (that day is left out), divided by the days
 * of that period. For someone who worked less than six months the working period is used. Periods listed in the
 * Enforcement Rules, article 2, are taken out together with their wages. Which payments count as wages and which
 * periods qualify are the caller's decisions.
 */
final class AverageWageCalculator
{
    private const ITEM = 'average_wage';
    private const MONTHS_PER_YEAR = 12;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /**
     * @param DateTimeImmutable $eventDate the day the event happened (dismissal, retirement, accident)
     * @param int $wages total wages earned in the period, excluded periods included
     * @param list<ExcludedPeriod> $excluded
     * @param int|null $actualWorkDays days actually worked, for wages paid by days, hours or pieces
     */
    public function calculate(
        DateTimeImmutable $eventDate,
        DateTimeImmutable $hireDate,
        int $wages,
        array $excluded = [],
        ?int $actualWorkDays = null,
    ): AverageWageResult {
        if ($wages < 0) {
            throw new InvalidInput('Wages must not be negative');
        }
        if ($eventDate <= $hireDate) {
            throw new InvalidInput('The event day must be after the hire date');
        }

        $rule = $this->rules->resolve(self::ITEM, $eventDate);
        $end = $eventDate->modify('-1 day');
        $start = $this->monthsBefore($eventDate, RuleValues::int($rule, 'period_months'));
        if ($hireDate > $start) {
            $start = $hireDate;
        }

        $days = $this->daysBetween($start, $end);
        $excludedDays = 0;
        $excludedWages = 0;
        foreach ($this->clippedAndMerged($excluded, $start, $end) as [$from, $to]) {
            $excludedDays += $this->daysBetween($from, $to);
        }
        foreach ($excluded as $period) {
            $excludedWages += $period->wages;
        }
        if ($excludedWages > $wages) {
            throw new InvalidInput('Wages of the excluded periods exceed the total wages');
        }
        $days -= $excludedDays;
        if ($days <= 0) {
            throw new InvalidInput('No days are left to average over');
        }
        $counted = $wages - $excludedWages;

        $perDay = Ratio::of($counted, $days);
        $usedFloor = false;
        if ($actualWorkDays !== null) {
            if ($actualWorkDays <= 0 || $actualWorkDays > $days) {
                throw new InvalidInput('Actual working days must be positive and not exceed the days counted');
            }
            $floorValues = $rule->values()['floor'] ?? null;
            if (!is_array($floorValues) || !is_int($floorValues[0] ?? null) || !is_int($floorValues[1] ?? null)) {
                throw new InvalidInput(sprintf('Rule "%s" has an invalid floor', $rule->item()));
            }
            $floor = Ratio::of($counted, $actualWorkDays)->times(Ratio::of($floorValues[0], $floorValues[1]));
            if ($perDay->compareTo($floor) < 0) {
                $perDay = $floor;
                $usedFloor = true;
            }
        }

        return new AverageWageResult($start, $end, $days, Money::of($counted), $perDay, $usedFloor, [$rule->reference()]);
    }

    /**
     * Same day of the month, or the last day of the month when that month is shorter.
     */
    private function monthsBefore(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $total = (int) $date->format('Y') * self::MONTHS_PER_YEAR + ((int) $date->format('n') - 1) - $months;
        $year = intdiv($total, self::MONTHS_PER_YEAR);
        $month = $total % self::MONTHS_PER_YEAR + 1;
        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $day = min((int) $date->format('j'), (int) $first->format('t'));

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
    }

    /**
     * Inclusive number of days from $from to $to.
     */
    private function daysBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return (int) $from->diff($to)->days + 1;
    }

    /**
     * @param list<ExcludedPeriod> $excluded
     * @return list<array{DateTimeImmutable, DateTimeImmutable}>
     */
    private function clippedAndMerged(array $excluded, DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $ranges = [];
        foreach ($excluded as $period) {
            $from = $period->from < $start ? $start : $period->from;
            $to = $period->to > $end ? $end : $period->to;
            if ($from <= $to) {
                $ranges[] = [$from, $to];
            }
        }
        usort($ranges, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($ranges as [$from, $to]) {
            $last = count($merged) - 1;
            if ($last >= 0 && $from <= $merged[$last][1]->modify('+1 day')) {
                if ($to > $merged[$last][1]) {
                    $merged[$last][1] = $to;
                }
                continue;
            }
            $merged[] = [$from, $to];
        }

        return $merged;
    }
}
