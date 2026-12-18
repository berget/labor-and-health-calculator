<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Rules;

/**
 * Where a rule value came from: an official document, its address and its content hash.
 */
final class RuleSource
{
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        public readonly string $sha256,
    ) {
    }
}
