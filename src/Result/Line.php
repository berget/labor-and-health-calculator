<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Result;

use LaborAndHealthCalculator\Money\Money;

final class Line
{
    public function __construct(
        public readonly string $label,
        public readonly Money $amount,
    ) {
    }
}
