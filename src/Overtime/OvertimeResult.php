<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Result\RuleReference;

final class OvertimeResult
{
    /**
     * @param list<OvertimeLine> $lines
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly Ratio $hourlyWage,
        public readonly array $lines,
        public readonly Money $total,
        public readonly array $rules,
    ) {
    }
}
