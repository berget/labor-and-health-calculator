<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Result\RuleReference;

/**
 * One version of a rule item, effective from a date through an optional end date (both inclusive).
 */
final class Rule
{
    private readonly string $from;
    private readonly ?string $to;

    /**
     * @param list<RuleSource> $sources
     * @param array<string, mixed> $values
     */
    public function __construct(
        private readonly string $item,
        private readonly DateTimeImmutable $effectiveFrom,
        private readonly ?DateTimeImmutable $effectiveTo,
        private readonly array $sources,
        private readonly array $values,
    ) {
        $this->from = $effectiveFrom->format('Y-m-d');
        $this->to = $effectiveTo?->format('Y-m-d');
        if ($item === '') {
            throw new InvalidInput('Rule item must not be empty');
        }
        if ($this->to !== null && $this->to < $this->from) {
            throw new InvalidInput(sprintf('Rule "%s" ends (%s) before it starts (%s)', $item, $this->to, $this->from));
        }
    }

    public function item(): string
    {
        return $this->item;
    }

    public function effectiveFrom(): DateTimeImmutable
    {
        return $this->effectiveFrom;
    }

    public function effectiveTo(): ?DateTimeImmutable
    {
        return $this->effectiveTo;
    }

    /**
     * @return list<RuleSource>
     */
    public function sources(): array
    {
        return $this->sources;
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }

    public function covers(DateTimeImmutable $date): bool
    {
        $day = $date->format('Y-m-d');

        return $day >= $this->from && ($this->to === null || $day <= $this->to);
    }

    public function overlaps(self $other): bool
    {
        return $this->item === $other->item
            && ($this->to === null || $this->to >= $other->from)
            && ($other->to === null || $other->to >= $this->from);
    }

    public function reference(): RuleReference
    {
        return new RuleReference($this->item, $this->from, $this->to, $this->sources);
    }
}
