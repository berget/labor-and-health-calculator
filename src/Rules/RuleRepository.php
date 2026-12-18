<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Rules;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\NoRuleForDate;

interface RuleRepository
{
    /**
     * @throws NoRuleForDate when no version of the item is effective on the date
     */
    public function resolve(string $item, DateTimeImmutable $date): Rule;
}
