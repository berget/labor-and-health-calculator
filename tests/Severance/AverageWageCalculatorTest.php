<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use LaborAndHealthCalculator\Severance\AverageWageCalculator;
use LaborAndHealthCalculator\Severance\ExcludedPeriod;
use PHPUnit\Framework\TestCase;

class AverageWageCalculatorTest extends TestCase
{
    private AverageWageCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new AverageWageCalculator(FileRuleRepository::builtIn());
    }

    private function d(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    public function testSixMonthsBeforeTheEventDayExcludingTheEventDay(): void
    {
        // 2026-06-18 to 2026-12-17 is 13 + 31 + 31 + 30 + 31 + 30 + 17 = 183 days.
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000);

        $this->assertSame('2026-06-18', $result->periodStart->format('Y-m-d'));
        $this->assertSame('2026-12-17', $result->periodEnd->format('Y-m-d'));
        $this->assertSame(183, $result->days);
        $this->assertSame(183000, $result->wages->amount());
        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(1000)));
        $this->assertFalse($result->usedFloor);
    }

    public function testTheAverageStaysAnExactFraction(): void
    {
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 200000);

        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(200000, 183)));
        $this->assertSame(1092, $result->perDayRounded(Rounding::Floor)->amount());
        $this->assertSame(1093, $result->perDayRounded(Rounding::Ceiling)->amount());
    }

    public function testLessThanSixMonthsOfServiceUsesTheWorkingPeriod(): void
    {
        // 2026-10-01 to 2026-12-17 is 31 + 30 + 17 = 78 days.
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2026-10-01'), 78000);

        $this->assertSame('2026-10-01', $result->periodStart->format('Y-m-d'));
        $this->assertSame(78, $result->days);
        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(1000)));
    }

    public function testHireOnTheFirstDayOfTheWindowIsNotShortened(): void
    {
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2026-06-18'), 183000);

        $this->assertSame(183, $result->days);
    }

    public function testEventDayNotAfterTheHireDateThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate($this->d('2026-12-18'), $this->d('2026-12-18'), 1000);
    }

    public function testExcludedPeriodsRemoveBothDaysAndWages(): void
    {
        // July is excluded: 31 days and 31,000 of wages belonging to it.
        $result = $this->calculator->calculate(
            $this->d('2026-12-18'),
            $this->d('2020-01-01'),
            183000,
            [new ExcludedPeriod($this->d('2026-07-01'), $this->d('2026-07-31'), 31000)]
        );

        $this->assertSame(152, $result->days);
        $this->assertSame(152000, $result->wages->amount());
        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(1000)));
    }

    public function testOverlappingExcludedPeriodsCountTheirDaysOnce(): void
    {
        $result = $this->calculator->calculate(
            $this->d('2026-12-18'),
            $this->d('2020-01-01'),
            183000,
            [
                new ExcludedPeriod($this->d('2026-07-01'), $this->d('2026-07-10')),
                new ExcludedPeriod($this->d('2026-07-05'), $this->d('2026-07-15')),
            ]
        );

        $this->assertSame(183 - 15, $result->days);
    }

    public function testExcludedDaysOutsideTheWindowAreIgnored(): void
    {
        $result = $this->calculator->calculate(
            $this->d('2026-12-18'),
            $this->d('2020-01-01'),
            183000,
            [
                new ExcludedPeriod($this->d('2026-06-10'), $this->d('2026-06-19')), // only 06-18 and 06-19 are inside
                new ExcludedPeriod($this->d('2026-12-17'), $this->d('2026-12-30')), // only 12-17 is inside
                new ExcludedPeriod($this->d('2026-01-01'), $this->d('2026-01-31')), // wholly outside
            ]
        );

        $this->assertSame(183 - 3, $result->days);
    }

    public function testExcludingEveryDayThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(
            $this->d('2026-12-18'),
            $this->d('2020-01-01'),
            0,
            [new ExcludedPeriod($this->d('2026-01-01'), $this->d('2026-12-31'))]
        );
    }

    public function testExcludedWagesCannotExceedTheTotal(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(
            $this->d('2026-12-18'),
            $this->d('2020-01-01'),
            1000,
            [new ExcludedPeriod($this->d('2026-07-01'), $this->d('2026-07-31'), 2000)]
        );
    }

    public function testSixtyPercentFloorAppliesWhenPaidByWorkedDays(): void
    {
        // 183,000 over 183 days is 1,000; over 100 worked days it is 1,830 and 60% of that is 1,098.
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000, [], 100);

        $this->assertTrue($result->usedFloor);
        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(1098)));
    }

    public function testSixtyPercentFloorIsNotAppliedWhenTheCalendarAverageIsHigher(): void
    {
        // 183,000 over 180 worked days is 1,016.67; 60% is 610 which is below 1,000.
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000, [], 180);

        $this->assertFalse($result->usedFloor);
        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(1000)));
    }

    public function testFloorKeepsTheExactFraction(): void
    {
        // 183,000 / 109 * 3/5 is about 1,007.3, just above 1,000, so the floor applies and stays a fraction.
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000, [], 109);

        $this->assertTrue($result->usedFloor);
        $this->assertSame(0, $result->perDay->compareTo(Ratio::of(183000 * 3, 109 * 5)));
    }

    public function testWorkedDaysMustBePositiveAndNotExceedTheDays(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000, [], 184);
    }

    public function testZeroWorkedDaysThrow(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000, [], 0);
    }

    public function testNegativeWagesThrow(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), -1);
    }

    public function testStartDayIsTheEndOfMonthWhenSixMonthsEarlierHasNoSameDay(): void
    {
        // 2026-08-31 minus six months has no 31 February, so the window starts on 2026-02-28 and runs to 2026-08-30.
        $result = $this->calculator->calculate($this->d('2026-08-31'), $this->d('2020-01-01'), 184000);

        $this->assertSame('2026-02-28', $result->periodStart->format('Y-m-d'));
        $this->assertSame(184, $result->days);
    }

    public function testExcludedPeriodMustNotEndBeforeItStarts(): void
    {
        $this->expectException(InvalidInput::class);
        new ExcludedPeriod($this->d('2026-07-31'), $this->d('2026-07-01'));
    }

    public function testResultCarriesRuleVersionAndSources(): void
    {
        $result = $this->calculator->calculate($this->d('2026-12-18'), $this->d('2020-01-01'), 183000);

        $this->assertSame('average_wage', $result->rules[0]->item);
        $this->assertSame('2024-01-01', $result->rules[0]->effectiveFrom);
        foreach ($result->rules[0]->sources as $source) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $source->sha256);
        }
    }

    public function testEventBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate($this->d('2023-12-31'), $this->d('2020-01-01'), 183000);
    }
}
