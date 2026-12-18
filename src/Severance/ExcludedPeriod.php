<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;

/**
 * A stretch of days that the Enforcement Rules, article 2, leave out of the average wage (sick leave,
 * maternity leave, unpaid leave and so on), both the days and the wages belonging to them. Both ends count.
 */
final class ExcludedPeriod
{
    /**
     * @param int $wages wages that belong to the part of this period inside the six month window
     */
    public function __construct(
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to,
        public readonly int $wages = 0,
    ) {
        if ($to < $from) {
            throw new InvalidInput('An excluded period must not end before it starts');
        }
        if ($wages < 0) {
            throw new InvalidInput('Wages of an excluded period must not be negative');
        }
    }
}
