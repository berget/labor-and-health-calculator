<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;

final class InMemoryRuleRepository implements RuleRepository
{
    /** @var array<string, list<Rule>> */
    private array $byItem = [];

    /**
     * @param iterable<Rule> $rules
     * @throws InvalidInput when two versions of one item have overlapping periods
     */
    public function __construct(iterable $rules)
    {
        foreach ($rules as $rule) {
            foreach ($this->byItem[$rule->item()] ?? [] as $existing) {
                if ($existing->overlaps($rule)) {
                    throw new InvalidInput(sprintf(
                        'Rule "%s" has overlapping periods starting %s and %s',
                        $rule->item(),
                        $existing->effectiveFrom()->format('Y-m-d'),
                        $rule->effectiveFrom()->format('Y-m-d')
                    ));
                }
            }
            $this->byItem[$rule->item()][] = $rule;
        }
    }

    public function resolve(string $item, DateTimeImmutable $date): Rule
    {
        foreach ($this->byItem[$item] ?? [] as $rule) {
            if ($rule->covers($date)) {
                return $rule;
            }
        }

        throw NoRuleForDate::for($item, $date);
    }
}
