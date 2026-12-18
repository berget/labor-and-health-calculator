<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Result;

use LaborAndHealthCalculator\Money\Money;

/**
 * A calculation outcome: the itemised lines plus the rule versions used.
 */
final class Calculation
{
    /**
     * @param list<Line> $lines
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly array $lines,
        public readonly array $rules,
    ) {
    }

    public function total(): Money
    {
        $total = Money::zero();
        foreach ($this->lines as $line) {
            $total = $total->plus($line->amount);
        }

        return $total;
    }
}
