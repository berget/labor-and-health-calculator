<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Money;

use LaborAndHealthCalculator\Exception\InvalidInput;

/**
 * An exact fraction kept as numerator and denominator, always in lowest terms.
 */
final class Ratio
{
    private function __construct(
        private readonly int $numerator,
        private readonly int $denominator,
    ) {
    }

    public static function of(int $numerator, int $denominator = 1): self
    {
        if ($denominator === 0) {
            throw new InvalidInput('Denominator must not be zero');
        }
        if ($numerator === 0) {
            return new self(0, 1);
        }
        if ($denominator < 0) {
            $numerator = CheckedInt::neg($numerator);
            $denominator = CheckedInt::neg($denominator);
        }
        $divisor = CheckedInt::gcd($numerator, $denominator);

        return new self(intdiv($numerator, $divisor), intdiv($denominator, $divisor));
    }

    public function numerator(): int
    {
        return $this->numerator;
    }

    public function denominator(): int
    {
        return $this->denominator;
    }

    public function plus(self $other): self
    {
        return self::of(
            CheckedInt::add(
                CheckedInt::mul($this->numerator, $other->denominator),
                CheckedInt::mul($other->numerator, $this->denominator)
            ),
            CheckedInt::mul($this->denominator, $other->denominator)
        );
    }

    public function times(self $other): self
    {
        return self::of(
            CheckedInt::mul($this->numerator, $other->numerator),
            CheckedInt::mul($this->denominator, $other->denominator)
        );
    }

    /**
     * @return int -1, 0 or 1
     */
    public function compareTo(self $other): int
    {
        return CheckedInt::mul($this->numerator, $other->denominator)
            <=> CheckedInt::mul($other->numerator, $this->denominator);
    }
}
