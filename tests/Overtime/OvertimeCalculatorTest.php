<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Overtime;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Overtime\DayType;
use LaborAndHealthCalculator\Overtime\OvertimeCalculator;
use LaborAndHealthCalculator\Overtime\OvertimeEntry;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Expected values are worked out by hand from monthly pay 36,000, whose hourly wage is exactly 150
 * (36,000 / 240), following the multipliers in Labor Standards Act articles 24 and 39.
 */
class OvertimeCalculatorTest extends TestCase
{
    private OvertimeCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new OvertimeCalculator(FileRuleRepository::builtIn());
    }

    private function date(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-06-15');
    }

    private function total(int $monthly, OvertimeEntry ...$entries): int
    {
        return $this->calculator->calculate($monthly, $this->date(), array_values($entries))->total->amount();
    }

    public function testHourlyWageIsMonthlyPayOver240AsAnExactFraction(): void
    {
        $this->assertSame(0, $this->calculator->hourlyWage(36000, $this->date())->compareTo(Ratio::of(150)));
        $this->assertSame(0, $this->calculator->hourlyWage(31000, $this->date())->compareTo(Ratio::of(31000, 240)));
    }

    public function testTheDivisorCanBeOverridden(): void
    {
        $this->assertSame(0, $this->calculator->hourlyWage(36000, $this->date(), 200)->compareTo(Ratio::of(180)));
    }

    /**
     * @return array<string, array{DayType, int, bool, int}>
     */
    public static function singleDay(): array
    {
        return [
            // Weekday: nothing up to 8 hours, then x4/3 for 2 hours, then x5/3.
            'weekday 8h, no overtime' => [DayType::Weekday, 480, false, 0],
            'weekday 8h01, one extra minute (3.33 rounds up)' => [DayType::Weekday, 481, false, 4],
            'weekday 10h, first tier ends' => [DayType::Weekday, 600, false, 400],
            'weekday 10h01, second tier starts' => [DayType::Weekday, 601, false, 405],
            'weekday 12h' => [DayType::Weekday, 720, false, 900],
            'weekday 13h, past the legal limit is still priced' => [DayType::Weekday, 780, false, 1150],
            'weekday half an hour' => [DayType::Weekday, 510, false, 100],
            // Rest day: x4/3 for 2 hours, x5/3 up to 8 hours, x8/3 beyond.
            'rest day 1h' => [DayType::RestDay, 60, false, 200],
            'rest day 2h, first tier ends' => [DayType::RestDay, 120, false, 400],
            'rest day 2h01' => [DayType::RestDay, 121, false, 405],
            'rest day 8h' => [DayType::RestDay, 480, false, 1900],
            'rest day 8h01' => [DayType::RestDay, 481, false, 1907],
            'rest day 9h' => [DayType::RestDay, 540, false, 2300],
            // Holiday (national holiday or paid leave worked): one day's wage for any attendance, then overtime.
            'holiday 1h still earns a full day' => [DayType::Holiday, 60, false, 1200],
            'holiday 8h' => [DayType::Holiday, 480, false, 1200],
            'holiday 8h01' => [DayType::Holiday, 481, false, 1204],
            'holiday 10h' => [DayType::Holiday, 600, false, 1600],
            'holiday 12h' => [DayType::Holiday, 720, false, 2100],
            // Statutory day off (only lawful in disasters): priced like a holiday.
            'day off 8h' => [DayType::DayOff, 480, false, 1200],
            'day off 10h' => [DayType::DayOff, 600, false, 1600],
            // Disaster extension: everything beyond 8 hours is doubled.
            'weekday disaster 10h' => [DayType::Weekday, 600, true, 600],
            'weekday disaster 8h' => [DayType::Weekday, 480, true, 0],
            'holiday disaster 10h' => [DayType::Holiday, 600, true, 1800],
            'day off disaster 12h' => [DayType::DayOff, 720, true, 2400],
            'no attendance' => [DayType::Holiday, 0, false, 0],
        ];
    }

    #[DataProvider('singleDay')]
    public function testSingleDay(DayType $type, int $minutes, bool $disaster, int $expected): void
    {
        $this->assertSame($expected, $this->total(36000, new OvertimeEntry($type, $minutes, $disaster)));
    }

    public function testRoundingHappensOnceOnTheMonthlyTotal(): void
    {
        // Hourly wage 31,000 / 240 = 129.1666...; one hour at 4/3 is 172.222...
        $one = new OvertimeEntry(DayType::Weekday, 540);

        $this->assertSame(173, $this->total(31000, $one));
        // Two such days add up to 344.44 -> 345; rounding each day first would give 346.
        $this->assertSame(345, $this->total(31000, $one, $one));
    }

    public function testTheRoundingModeIsChosenByTheCaller(): void
    {
        $entry = [new OvertimeEntry(DayType::Weekday, 540)];

        $this->assertSame(173, $this->calculator->calculate(31000, $this->date(), $entry)->total->amount());
        $this->assertSame(173, $this->calculator->calculate(31000, $this->date(), $entry, Rounding::Ceiling)->total->amount());
        $this->assertSame(172, $this->calculator->calculate(31000, $this->date(), $entry, Rounding::Nearest)->total->amount());
        $this->assertSame(172, $this->calculator->calculate(31000, $this->date(), $entry, Rounding::Floor)->total->amount());
    }

    public function testEntriesAreIndependentAndAdd(): void
    {
        $this->assertSame(
            400 + 1900 + 1200,
            $this->total(
                36000,
                new OvertimeEntry(DayType::Weekday, 600),
                new OvertimeEntry(DayType::RestDay, 480),
                new OvertimeEntry(DayType::Holiday, 300),
            )
        );
    }

    public function testLinesShowTheExactAmountOfEachEntry(): void
    {
        $result = $this->calculator->calculate(31000, $this->date(), [
            new OvertimeEntry(DayType::Weekday, 540),
            new OvertimeEntry(DayType::RestDay, 60),
        ]);

        $this->assertCount(2, $result->lines);
        // 129.1666... x 4/3 for the weekday hour and for the rest day hour
        $this->assertSame(0, $result->lines[0]->exact->compareTo(Ratio::of(31000, 240)->times(Ratio::of(4, 3))));
        $this->assertSame(0, $result->lines[1]->exact->compareTo(Ratio::of(31000, 240)->times(Ratio::of(4, 3))));
        $this->assertStringContainsString('休息日', $result->lines[1]->label);
    }

    public function testNoEntriesMeansNothingToPay(): void
    {
        $this->assertSame(0, $this->calculator->calculate(36000, $this->date(), [])->total->amount());
    }

    public function testResultCarriesRuleVersionAndSources(): void
    {
        $result = $this->calculator->calculate(36000, $this->date(), [new OvertimeEntry(DayType::Weekday, 600)]);

        $this->assertSame('overtime', $result->rules[0]->item);
        $this->assertSame('2024-01-01', $result->rules[0]->effectiveFrom);
        $this->assertGreaterThanOrEqual(2, count($result->rules[0]->sources));
        foreach ($result->rules[0]->sources as $source) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $source->sha256);
        }
    }

    public function testDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate(36000, new DateTimeImmutable('2023-12-31'), [new OvertimeEntry(DayType::Weekday, 600)]);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidMinutes(): array
    {
        return ['negative' => [-1], 'more than a day' => [1441]];
    }

    #[DataProvider('invalidMinutes')]
    public function testMinutesOutsideOneDayThrow(int $minutes): void
    {
        $this->expectException(InvalidInput::class);
        new OvertimeEntry(DayType::Weekday, $minutes);
    }

    public function testNonPositiveMonthlyPayThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->hourlyWage(0, $this->date());
    }

    public function testNonPositiveDivisorThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->hourlyWage(36000, $this->date(), 0);
    }
}
