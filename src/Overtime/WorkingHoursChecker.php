<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Rules\Rule;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Checks one month of work against the limits in Labor Standards Act articles 32 and 36.
 *
 * Extended working time is what exceeds the ordinary hours of a day plus all work on a rest day. Work extended
 * because of a disaster, accident or emergency is not subject to the daily and monthly limits and is left out
 * of the monthly total. Weekly hours above 40 are not examined, because the week's boundaries are agreed
 * between employer and employee.
 */
final class WorkingHoursChecker
{
    private const ITEM = 'working_hours';
    private const MINUTES_PER_HOUR = 60;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /**
     * @param list<OvertimeEntry> $entries every day worked in the month
     * @param bool $consentGiven the union (or labor-management meeting) agreed to the higher monthly limit
     * @param int|null $otherMonthsOvertimeMinutes extended minutes of the other months in the same three-month cycle
     */
    public function check(
        DateTimeImmutable $date,
        array $entries,
        bool $consentGiven = false,
        ?int $otherMonthsOvertimeMinutes = null,
    ): WorkingHoursReport {
        if ($otherMonthsOvertimeMinutes !== null && $otherMonthsOvertimeMinutes < 0) {
            throw new InvalidInput('Overtime minutes of the other months must not be negative');
        }

        $rule = $this->rules->resolve(self::ITEM, $date);
        $dailyLimit = RuleValues::int($rule, 'daily_max_hours') * self::MINUTES_PER_HOUR;
        $violations = [];
        $overtime = 0;

        foreach ($entries as $entry) {
            if ($entry->disaster) {
                continue;
            }
            if ($entry->minutesWorked > $dailyLimit) {
                $violations[] = new WorkingHoursViolation(
                    'daily_limit',
                    sprintf('%s出勤 %d 分鐘，超過單日正常加延長工時上限', $entry->dayType->label(), $entry->minutesWorked),
                    $entry->minutesWorked,
                    $dailyLimit
                );
            }
            $overtime += max(0, $entry->minutesWorked - $this->ordinaryMinutes($rule, $entry->dayType));
        }

        $monthlyKey = $consentGiven ? 'monthly_overtime_max_hours_with_consent' : 'monthly_overtime_max_hours';
        $monthlyLimit = RuleValues::int($rule, $monthlyKey) * self::MINUTES_PER_HOUR;
        if ($overtime > $monthlyLimit) {
            $violations[] = new WorkingHoursViolation('monthly_limit', '單月延長工時超過上限', $overtime, $monthlyLimit);
        }

        if ($consentGiven && $otherMonthsOvertimeMinutes !== null) {
            $threeMonthLimit = RuleValues::int($rule, 'three_month_overtime_max_hours') * self::MINUTES_PER_HOUR;
            $cycleTotal = $overtime + $otherMonthsOvertimeMinutes;
            if ($cycleTotal > $threeMonthLimit) {
                $violations[] = new WorkingHoursViolation('three_month_limit', '每三個月延長工時合計超過上限', $cycleTotal, $threeMonthLimit);
            }
        }

        return new WorkingHoursReport($violations, $overtime, [$rule->reference()]);
    }

    private function ordinaryMinutes(Rule $rule, DayType $type): int
    {
        $hours = $rule->values()['ordinary_hours'] ?? null;
        $value = is_array($hours) ? ($hours[$type->value] ?? null) : null;
        if (!is_int($value) || $value < 0) {
            throw new InvalidInput(sprintf('Rule "%s" has no ordinary hours for "%s"', $rule->item(), $type->value));
        }

        return $value * self::MINUTES_PER_HOUR;
    }
}
