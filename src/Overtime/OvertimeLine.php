<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

use LaborAndHealthCalculator\Money\Ratio;

/**
 * The exact overtime pay of one entry. It is not rounded; only the monthly total is.
 */
final class OvertimeLine
{
    public function __construct(
        public readonly string $label,
        public readonly Ratio $exact,
    ) {
    }
}
