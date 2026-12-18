<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Result\RuleReference;

final class AverageWageResult
{
    /**
     * @param int $days days counted, after leaving out the excluded periods
     * @param Money $wages wages counted, after leaving out the wages of the excluded periods
     * @param Ratio $perDay the average wage per day, an exact fraction
     * @param bool $usedFloor true when the 60% floor replaced the calendar average
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly DateTimeImmutable $periodStart,
        public readonly DateTimeImmutable $periodEnd,
        public readonly int $days,
        public readonly Money $wages,
        public readonly Ratio $perDay,
        public readonly bool $usedFloor,
        public readonly array $rules,
    ) {
    }

    public function perDayRounded(Rounding $rounding): Money
    {
        return Money::of(1)->timesRatio($this->perDay, $rounding);
    }
}
