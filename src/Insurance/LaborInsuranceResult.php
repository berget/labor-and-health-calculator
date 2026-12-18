<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Insurance;

use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Result\Line;
use LaborAndHealthCalculator\Result\RuleReference;

final class LaborInsuranceResult
{
    /**
     * @param list<Line> $lines
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly Money $insuredSalary,
        public readonly Money $employee,
        public readonly Money $employer,
        public readonly array $lines,
        public readonly array $rules,
    ) {
    }
}
