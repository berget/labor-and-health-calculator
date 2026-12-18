<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;

/**
 * A length of service in whole years, whole months and remaining days.
 *
 * Months are added to the start date; when the target month is shorter than the start day, the last day of that
 * month is used. The Ministry of Labor's calculator has special branches for starts on the 29th to the 31st, so
 * the day count can differ by a day there.
 */
final class ServicePeriod
{
    private const MONTHS_PER_YEAR = 12;

    private function __construct(
        public readonly int $years,
        public readonly int $months,
        public readonly int $days,
    ) {
    }

    /**
     * From $start up to, but not including, $endExclusive. To count the last day of work pass the day after it.
     */
    public static function between(DateTimeImmutable $start, DateTimeImmutable $endExclusive): self
    {
        if ($endExclusive < $start) {
            throw new InvalidInput('The end of a service period must not be before its start');
        }

        $total = ((int) $endExclusive->format('Y') - (int) $start->format('Y')) * self::MONTHS_PER_YEAR
            + ((int) $endExclusive->format('n') - (int) $start->format('n'));
        while ($total > 0 && self::addMonths($start, $total) > $endExclusive) {
            $total--;
        }
        $days = (int) self::addMonths($start, $total)->diff($endExclusive)->days;

        return new self(intdiv($total, self::MONTHS_PER_YEAR), $total % self::MONTHS_PER_YEAR, $days);
    }

    public function wholeMonths(): int
    {
        return $this->years * self::MONTHS_PER_YEAR + $this->months;
    }

    private static function addMonths(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $total = (int) $date->format('Y') * self::MONTHS_PER_YEAR + ((int) $date->format('n') - 1) + $months;
        $year = intdiv($total, self::MONTHS_PER_YEAR);
        $month = $total % self::MONTHS_PER_YEAR + 1;
        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $day = min((int) $date->format('j'), (int) $first->format('t'));

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
    }
}
