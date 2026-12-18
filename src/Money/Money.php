<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Money;

/**
 * An amount in whole dollars. Floating point never enters the picture.
 */
final class Money
{
    private function __construct(private readonly int $amount)
    {
    }

    public static function of(int $amount): self
    {
        return new self($amount);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function plus(self $other): self
    {
        return new self(CheckedInt::add($this->amount, $other->amount));
    }

    public function minus(self $other): self
    {
        return new self(CheckedInt::sub($this->amount, $other->amount));
    }

    public function times(int $factor): self
    {
        return new self(CheckedInt::mul($this->amount, $factor));
    }

    public function timesRatio(Ratio $ratio, Rounding $rounding): self
    {
        $product = CheckedInt::mul($this->amount, $ratio->numerator());
        $divisor = $ratio->denominator();

        if ($rounding === Rounding::Nearest && $product < 0) {
            // Ties go away from zero, so round the magnitude and restore the sign.
            return new self(CheckedInt::neg(self::roundNearest(CheckedInt::neg($product), $divisor)));
        }
        if ($rounding === Rounding::Nearest) {
            return new self(self::roundNearest($product, $divisor));
        }

        [$quotient, $remainder] = CheckedInt::floorDivMod($product, $divisor);
        if ($rounding === Rounding::Ceiling && $remainder > 0) {
            $quotient = CheckedInt::add($quotient, 1);
        }

        return new self($quotient);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount;
    }

    /**
     * Round a non-negative numerator over a positive divisor, ties up.
     */
    private static function roundNearest(int $numerator, int $divisor): int
    {
        [$quotient, $remainder] = CheckedInt::floorDivMod($numerator, $divisor);

        // remainder >= divisor - remainder, written without doubling to avoid overflow
        return $remainder >= $divisor - $remainder ? CheckedInt::add($quotient, 1) : $quotient;
    }
}
