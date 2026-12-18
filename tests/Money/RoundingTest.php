<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Money;

use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RoundingTest extends TestCase
{
    /**
     * @return array<string, array{int, int, int, Rounding, int}>
     */
    public static function cases(): array
    {
        return [
            // exact division is never adjusted
            'exact, nearest' => [30000, 1, 3, Rounding::Nearest, 10000],
            'exact, ceiling' => [30000, 1, 3, Rounding::Ceiling, 10000],
            'exact, floor' => [30000, 1, 3, Rounding::Floor, 10000],
            // 100 / 3 = 33.33...
            'low fraction, nearest' => [100, 1, 3, Rounding::Nearest, 33],
            'low fraction, ceiling' => [100, 1, 3, Rounding::Ceiling, 34],
            'low fraction, floor' => [100, 1, 3, Rounding::Floor, 33],
            // 200 / 3 = 66.66...
            'high fraction, nearest' => [200, 1, 3, Rounding::Nearest, 67],
            'high fraction, ceiling' => [200, 1, 3, Rounding::Ceiling, 67],
            'high fraction, floor' => [200, 1, 3, Rounding::Floor, 66],
            // 5 / 2 = 2.5 and 7 / 2 = 3.5, ties go away from zero
            'tie 2.5, nearest' => [5, 1, 2, Rounding::Nearest, 3],
            'tie 3.5, nearest' => [7, 1, 2, Rounding::Nearest, 4],
            'tie 2.5, ceiling' => [5, 1, 2, Rounding::Ceiling, 3],
            'tie 2.5, floor' => [5, 1, 2, Rounding::Floor, 2],
            // negative amounts: nearest away from zero, ceiling toward +inf, floor toward -inf
            'negative tie, nearest' => [-5, 1, 2, Rounding::Nearest, -3],
            'negative fraction, nearest' => [-100, 1, 3, Rounding::Nearest, -33],
            'negative fraction, ceiling' => [-100, 1, 3, Rounding::Ceiling, -33],
            'negative fraction, floor' => [-100, 1, 3, Rounding::Floor, -34],
            // negative ratio behaves like a negative amount
            'negative ratio, floor' => [100, -1, 3, Rounding::Floor, -34],
            // 4/3 overtime factor on an hourly wage of 125
            'four thirds, nearest' => [125, 4, 3, Rounding::Nearest, 167],
            'four thirds, ceiling' => [125, 4, 3, Rounding::Ceiling, 167],
            'four thirds, floor' => [125, 4, 3, Rounding::Floor, 166],
            // 5/3 on 125 = 208.33...
            'five thirds, nearest' => [125, 5, 3, Rounding::Nearest, 208],
            'five thirds, ceiling' => [125, 5, 3, Rounding::Ceiling, 209],
            'zero stays zero' => [0, 5, 3, Rounding::Ceiling, 0],
        ];
    }

    #[DataProvider('cases')]
    public function testRounding(int $amount, int $num, int $den, Rounding $mode, int $expected): void
    {
        $actual = Money::of($amount)->timesRatio(Ratio::of($num, $den), $mode)->amount();

        $this->assertSame($expected, $actual);
    }
}
