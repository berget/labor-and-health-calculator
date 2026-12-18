<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Money;

use LaborAndHealthCalculator\Exception\InvalidInput;

/**
 * Integer arithmetic that refuses to overflow into floating point.
 *
 * @internal
 */
final class CheckedInt
{
    public static function add(int $a, int $b): int
    {
        return self::guard($a + $b);
    }

    public static function sub(int $a, int $b): int
    {
        return self::guard($a - $b);
    }

    public static function mul(int $a, int $b): int
    {
        return self::guard($a * $b);
    }

    public static function neg(int $a): int
    {
        return self::guard(-$a);
    }

    public static function gcd(int $a, int $b): int
    {
        $a = $a < 0 ? self::neg($a) : $a;
        $b = $b < 0 ? self::neg($b) : $b;
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }

        return $a;
    }

    /**
     * Floor division by a positive divisor, returning quotient and remainder (0 <= remainder < divisor).
     *
     * @return array{int, int}
     */
    public static function floorDivMod(int $value, int $divisor): array
    {
        $quotient = intdiv($value, $divisor);
        $remainder = $value % $divisor;
        if ($remainder < 0) {
            $quotient = self::sub($quotient, 1);
            $remainder = self::add($remainder, $divisor);
        }

        return [$quotient, $remainder];
    }

    private static function guard(int|float $result): int
    {
        if (!is_int($result)) {
            throw new InvalidInput('Integer overflow');
        }

        return $result;
    }
}
