<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Leave;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Rules\RuleRepository;

/**
 * Looks up how much of a statutory leave applies on a date.
 *
 * The date picks the rule version. A right that is still open on the day a new rule takes effect gets the new
 * amount (Ministry of Labor Q&A), so for such a case pass a date inside the open period on or after that day.
 */
final class StatutoryLeaveCalculator
{
    private const ITEM = 'statutory_leave';

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    public function entitlement(LeaveType $type, DateTimeImmutable $date): StatutoryLeaveEntitlement
    {
        $rule = $this->rules->resolve(self::ITEM, $date);
        $values = $rule->values();
        $leaves = $values['leaves'] ?? null;
        $entry = is_array($leaves) ? ($leaves[$type->value] ?? null) : null;
        if (!is_array($entry) || !is_int($entry['amount'] ?? null)) {
            throw new InvalidInput(sprintf('Rule "%s" has no amount for "%s"', $rule->item(), $type->value));
        }
        $unit = LeaveUnit::tryFrom(is_string($entry['unit'] ?? null) ? $entry['unit'] : '');
        if ($unit === null) {
            throw new InvalidInput(sprintf('Rule "%s" has an invalid unit for "%s"', $rule->item(), $type->value));
        }

        $pay = $entry['pay'] ?? null;
        $ratio = null;
        if ($pay !== null) {
            if (!is_array($pay) || !is_int($pay[0] ?? null) || !is_int($pay[1] ?? null)) {
                throw new InvalidInput(sprintf('Rule "%s" has an invalid pay ratio for "%s"', $rule->item(), $type->value));
            }
            $ratio = Ratio::of($pay[0], $pay[1]);
        }

        return new StatutoryLeaveEntitlement($type, $entry['amount'], $unit, $ratio, [$rule->reference()]);
    }
}
