<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Money;

/**
 * How a fractional amount becomes whole dollars. Callers always choose explicitly.
 */
enum Rounding
{
    /** Round half away from zero (四捨五入). */
    case Nearest;

    /** Toward positive infinity (無條件進位). */
    case Ceiling;

    /** Toward negative infinity (無條件捨去). */
    case Floor;
}
