<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\Rule;
use LaborAndHealthCalculator\Rules\RuleRepository;
use LaborAndHealthCalculator\Rules\RuleValues;

/**
 * Overtime pay for monthly-paid employees.
 *
 * Every entry is priced as an exact fraction of the hourly wage; the entries are added and only the
 * monthly total is rounded, the way the Ministry of Labor's calculator does it (rounding up by default).
 */
final class OvertimeCalculator
{
    private const ITEM = 'overtime';
    private const MINUTES_PER_HOUR = 60;

    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /**
     * Hourly wage as an exact fraction. The divisor defaults to the rule's 240 hours.
     */
    public function hourlyWage(int $monthlyWage, DateTimeImmutable $date, ?int $monthlyHours = null): Ratio
    {
        if ($monthlyWage <= 0) {
            throw new InvalidInput('Monthly wage must be positive');
        }
        $hours = $monthlyHours ?? RuleValues::int($this->rules->resolve(self::ITEM, $date), 'monthly_hours');
        if ($hours <= 0) {
            throw new InvalidInput('Monthly hours must be positive');
        }

        return Ratio::of($monthlyWage, $hours);
    }

    /**
     * @param list<OvertimeEntry> $entries
     */
    public function calculate(
        int $monthlyWage,
        DateTimeImmutable $date,
        array $entries,
        Rounding $rounding = Rounding::Ceiling,
        ?int $monthlyHours = null,
    ): OvertimeResult {
        $rule = $this->rules->resolve(self::ITEM, $date);
        $hourly = $this->hourlyWage($monthlyWage, $date, $monthlyHours);

        $lines = [];
        $sum = Ratio::of(0);
        foreach ($entries as $entry) {
            $exact = $hourly->times($this->multiplierHours($rule, $entry));
            $lines[] = new OvertimeLine(sprintf('%s出勤 %d 分鐘', $entry->dayType->label(), $entry->minutesWorked), $exact);
            $sum = $sum->plus($exact);
        }

        return new OvertimeResult($hourly, $lines, Money::of(1)->timesRatio($sum, $rounding), [$rule->reference()]);
    }

    /**
     * Hours of pay (in units of one hourly wage) that one entry earns.
     */
    private function multiplierHours(Rule $rule, OvertimeEntry $entry): Ratio
    {
        if ($entry->minutesWorked === 0) {
            return Ratio::of(0);
        }

        $config = $this->dayConfig($rule, $entry->dayType);
        $worked = Ratio::of($entry->minutesWorked, self::MINUTES_PER_HOUR);
        $free = Ratio::of($config['free_hours']);
        $remaining = $worked->compareTo($free) > 0 ? $worked->plus(Ratio::of(-$config['free_hours'])) : Ratio::of(0);

        $pay = Ratio::of($config['flat_hours']);
        foreach ($entry->disaster ? $config['disaster_tiers'] : $config['tiers'] as [$limit, $multiplier]) {
            if ($remaining->compareTo(Ratio::of(0)) <= 0) {
                break;
            }
            $inTier = $remaining;
            if ($limit !== null && $remaining->compareTo(Ratio::of($limit)) > 0) {
                $inTier = Ratio::of($limit);
            }
            $pay = $pay->plus($inTier->times($multiplier));
            $remaining = $remaining->plus(Ratio::of(-1)->times($inTier));
        }

        return $pay;
    }

    /**
     * @return array{free_hours: int, flat_hours: int, tiers: list<array{int|null, Ratio}>, disaster_tiers: list<array{int|null, Ratio}>}
     */
    private function dayConfig(Rule $rule, DayType $type): array
    {
        $all = $rule->values()['day_types'] ?? null;
        $config = is_array($all) ? ($all[$type->value] ?? null) : null;
        if (!is_array($config) || !is_int($config['free_hours'] ?? null) || !is_int($config['flat_hours'] ?? null)) {
            throw new InvalidInput(sprintf('Rule "%s" has no valid configuration for "%s"', $rule->item(), $type->value));
        }

        return [
            'free_hours' => $config['free_hours'],
            'flat_hours' => $config['flat_hours'],
            'tiers' => $this->tiers($rule, $config['tiers'] ?? null),
            'disaster_tiers' => $this->tiers($rule, $config['disaster_tiers'] ?? null),
        ];
    }

    /**
     * @return list<array{int|null, Ratio}>
     */
    private function tiers(Rule $rule, mixed $raw): array
    {
        if (!is_array($raw) || $raw === []) {
            throw new InvalidInput(sprintf('Rule "%s" has an invalid tier list', $rule->item()));
        }
        $tiers = [];
        foreach ($raw as $tier) {
            $limit = is_array($tier) ? ($tier[0] ?? null) : null;
            $ratio = is_array($tier) ? ($tier[1] ?? null) : null;
            if (($limit !== null && !is_int($limit)) || !is_array($ratio) || !is_int($ratio[0] ?? null) || !is_int($ratio[1] ?? null)) {
                throw new InvalidInput(sprintf('Rule "%s" has an invalid tier', $rule->item()));
            }
            $tiers[] = [$limit, Ratio::of($ratio[0], $ratio[1])];
        }

        return $tiers;
    }
}
