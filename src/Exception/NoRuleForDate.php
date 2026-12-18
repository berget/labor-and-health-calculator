<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Exception;

use DateTimeImmutable;
use RuntimeException;

/**
 * Raised when no rule version covers the requested item on the requested date.
 */
final class NoRuleForDate extends RuntimeException
{
    public static function for(string $item, DateTimeImmutable $date): self
    {
        return new self(sprintf('No rule for "%s" on %s', $item, $date->format('Y-m-d')));
    }
}
