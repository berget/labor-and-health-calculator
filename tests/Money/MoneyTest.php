<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Money;

use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function testHoldsWholeDollars(): void
    {
        $this->assertSame(30000, Money::of(30000)->amount());
        $this->assertSame(0, Money::zero()->amount());
    }

    public function testAddAndSubtract(): void
    {
        $this->assertSame(804, Money::of(742)->plus(Money::of(62))->amount());
        $this->assertSame(680, Money::of(742)->minus(Money::of(62))->amount());
        $this->assertSame(-5, Money::of(10)->minus(Money::of(15))->amount());
    }

    public function testTimesInteger(): void
    {
        $this->assertSame(90000, Money::of(30000)->times(3)->amount());
        $this->assertSame(-60, Money::of(20)->times(-3)->amount());
    }

    public function testEquality(): void
    {
        $this->assertTrue(Money::of(5)->equals(Money::of(5)));
        $this->assertFalse(Money::of(5)->equals(Money::of(6)));
    }

    public function testOverflowOnAddThrows(): void
    {
        $this->expectException(InvalidInput::class);
        Money::of(PHP_INT_MAX)->plus(Money::of(1));
    }

    public function testOverflowOnSubtractThrows(): void
    {
        $this->expectException(InvalidInput::class);
        Money::of(PHP_INT_MIN)->minus(Money::of(1));
    }

    public function testOverflowOnTimesThrows(): void
    {
        $this->expectException(InvalidInput::class);
        Money::of(PHP_INT_MAX)->times(2);
    }

    public function testTimesRatioWithExactDivision(): void
    {
        $this->assertSame(
            10000,
            Money::of(30000)->timesRatio(Ratio::of(1, 3), Rounding::Nearest)->amount()
        );
    }

    public function testTimesRatioOverflowThrows(): void
    {
        $this->expectException(InvalidInput::class);
        Money::of(PHP_INT_MAX)->timesRatio(Ratio::of(2, 3), Rounding::Floor);
    }

    public function testFloatIsRejectedAtTheTypeBoundary(): void
    {
        $this->expectException(\TypeError::class);
        Money::of(1.5); // @phpstan-ignore argument.type
    }
}
