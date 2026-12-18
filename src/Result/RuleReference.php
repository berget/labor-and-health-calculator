<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Result;

use LaborAndHealthCalculator\Rules\RuleSource;

/**
 * Which rule version a result was computed with, and where that version comes from.
 */
final class RuleReference
{
    /**
     * @param list<RuleSource> $sources
     */
    public function __construct(
        public readonly string $item,
        public readonly string $effectiveFrom,
        public readonly ?string $effectiveTo,
        public readonly array $sources,
    ) {
    }
}
