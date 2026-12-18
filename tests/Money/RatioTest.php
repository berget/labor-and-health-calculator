<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Money;

use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Ratio;
use PHPUnit\Framework\TestCase;

class RatioTest extends TestCase
{
    public function testReducesToLowestTerms(): void
    {
        $ratio = Ratio::of(4, 12);
        $this->assertSame(1, $ratio->numerator());
        $this->assertSame(3, $ratio->denominator());
    }

    public function testDenominatorIsAlwaysPositive(): void
    {
        $ratio = Ratio::of(1, -3);
        $this->assertSame(-1, $ratio->numerator());
        $this->assertSame(3, $ratio->denominator());
    }

    public function testZeroNormalisesToZeroOverOne(): void
    {
        $ratio = Ratio::of(0, 7);
        $this->assertSame(0, $ratio->numerator());
        $this->assertSame(1, $ratio->denominator());
    }

    public function testWholeNumberDefaultsToDenominatorOne(): void
    {
        $this->assertSame(1, Ratio::of(5)->denominator());
    }

    public function testZeroDenominatorThrows(): void
    {
        $this->expectException(InvalidInput::class);
        Ratio::of(1, 0);
    }

    public function testAdd(): void
    {
        $sum = Ratio::of(1, 3)->plus(Ratio::of(1, 6));
        $this->assertSame(1, $sum->numerator());
        $this->assertSame(2, $sum->denominator());
    }

    public function testMultiply(): void
    {
        $product = Ratio::of(4, 3)->times(Ratio::of(3, 8));
        $this->assertSame(1, $product->numerator());
        $this->assertSame(2, $product->denominator());
    }

    public function testOnePlusOneThirdIsFourThirds(): void
    {
        $sum = Ratio::of(1)->plus(Ratio::of(1, 3));
        $this->assertSame(4, $sum->numerator());
        $this->assertSame(3, $sum->denominator());
    }

    public function testCompareByCrossMultiplication(): void
    {
        $this->assertSame(-1, Ratio::of(1, 3)->compareTo(Ratio::of(1, 2)));
        $this->assertSame(0, Ratio::of(2, 6)->compareTo(Ratio::of(1, 3)));
        $this->assertSame(1, Ratio::of(2, 3)->compareTo(Ratio::of(1, 2)));
    }

    public function testOverflowThrows(): void
    {
        $this->expectException(InvalidInput::class);
        Ratio::of(PHP_INT_MAX, 2)->plus(Ratio::of(PHP_INT_MAX, 3));
    }
}
