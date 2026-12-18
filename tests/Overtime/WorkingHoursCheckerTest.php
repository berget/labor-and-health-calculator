<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Overtime;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Overtime\DayType;
use LaborAndHealthCalculator\Overtime\OvertimeEntry;
use LaborAndHealthCalculator\Overtime\WorkingHoursChecker;
use LaborAndHealthCalculator\Overtime\WorkingHoursViolation;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\TestCase;

class WorkingHoursCheckerTest extends TestCase
{
    private WorkingHoursChecker $checker;

    protected function setUp(): void
    {
        $this->checker = new WorkingHoursChecker(FileRuleRepository::builtIn());
    }

    private function date(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-06-15');
    }

    /**
     * @param list<OvertimeEntry> $entries
     * @return list<string>
     */
    private function codes(array $entries, bool $consent = false, ?int $otherMonths = null): array
    {
        $report = $this->checker->check($this->date(), $entries, $consent, $otherMonths);

        return array_map(static fn (WorkingHoursViolation $v): string => $v->code, $report->violations);
    }

    /**
     * @return list<OvertimeEntry>
     */
    private function weekdays(int $count, int $minutes): array
    {
        return array_fill(0, $count, new OvertimeEntry(DayType::Weekday, $minutes));
    }

    public function testExactlyTwelveHoursInADayIsAllowed(): void
    {
        $this->assertSame([], $this->codes([new OvertimeEntry(DayType::Weekday, 720)]));
    }

    public function testOneMinuteOverTwelveHoursIsReported(): void
    {
        $report = $this->checker->check($this->date(), [new OvertimeEntry(DayType::Weekday, 721)]);

        $this->assertCount(1, $report->violations);
        $this->assertSame('daily_limit', $report->violations[0]->code);
        $this->assertSame(721, $report->violations[0]->actualMinutes);
        $this->assertSame(720, $report->violations[0]->limitMinutes);
    }

    public function testTheDailyLimitAlsoAppliesToRestDayWork(): void
    {
        $this->assertSame(['daily_limit'], $this->codes([new OvertimeEntry(DayType::RestDay, 721)]));
    }

    public function testEachOffendingDayIsReportedOnce(): void
    {
        $this->assertSame(
            ['daily_limit', 'daily_limit'],
            $this->codes([new OvertimeEntry(DayType::Weekday, 800), new OvertimeEntry(DayType::Weekday, 750)])
        );
    }

    public function testExactly46HoursOfOvertimeInAMonthIsAllowed(): void
    {
        // 23 days x 10h = 2h overtime each = 46h
        $this->assertSame([], $this->codes($this->weekdays(23, 600)));
    }

    public function testOneMinuteOver46HoursIsReported(): void
    {
        $entries = array_merge($this->weekdays(23, 600), [new OvertimeEntry(DayType::Weekday, 481)]);
        $report = $this->checker->check($this->date(), $entries);

        $this->assertSame(['monthly_limit'], array_map(static fn ($v): string => $v->code, $report->violations));
        $this->assertSame(46 * 60 + 1, $report->violations[0]->actualMinutes);
        $this->assertSame(46 * 60, $report->violations[0]->limitMinutes);
        $this->assertSame(46 * 60 + 1, $report->overtimeMinutes);
    }

    public function testConsentRaisesTheMonthlyLimitTo54Hours(): void
    {
        $fiftyFour = $this->weekdays(27, 600);
        $this->assertSame(['monthly_limit'], $this->codes($fiftyFour));
        $this->assertSame([], $this->codes($fiftyFour, true));
        $this->assertSame(['monthly_limit'], $this->codes(array_merge($fiftyFour, [new OvertimeEntry(DayType::Weekday, 481)]), true));
    }

    public function testRestDayWorkCountsFullyTowardTheMonthlyTotal(): void
    {
        // Six rest days of 8h are 48h of overtime although no weekday exceeded 8h.
        $entries = array_fill(0, 6, new OvertimeEntry(DayType::RestDay, 480));

        $this->assertSame(['monthly_limit'], $this->codes($entries));
        $this->assertSame(48 * 60, $this->checker->check($this->date(), $entries)->overtimeMinutes);
    }

    public function testHolidayAndDayOffCountOnlyHoursBeyondEight(): void
    {
        $entries = [new OvertimeEntry(DayType::Holiday, 600), new OvertimeEntry(DayType::DayOff, 480), new OvertimeEntry(DayType::Weekday, 480)];

        $this->assertSame(120, $this->checker->check($this->date(), $entries)->overtimeMinutes);
    }

    public function testDisasterWorkIsExemptFromDailyAndMonthlyLimits(): void
    {
        $entries = array_merge($this->weekdays(23, 600), [new OvertimeEntry(DayType::Weekday, 900, true), new OvertimeEntry(DayType::RestDay, 840, true)]);
        $report = $this->checker->check($this->date(), $entries);

        $this->assertSame([], $report->violations);
        $this->assertSame(46 * 60, $report->overtimeMinutes);
    }

    public function testThreeMonthTotalIsCheckedWhenTheCallerGivesTheOtherMonths(): void
    {
        $month = $this->weekdays(27, 600); // 54h with consent
        $other138 = 138 * 60 - 54 * 60;

        $this->assertSame([], $this->codes($month, true, $other138));
        $this->assertSame(['three_month_limit'], $this->codes($month, true, $other138 + 1));
    }

    public function testThreeMonthTotalIsSkippedWithoutOtherMonths(): void
    {
        $this->assertSame([], $this->codes($this->weekdays(27, 600), true));
    }

    public function testNothingWorkedIsFine(): void
    {
        $report = $this->checker->check($this->date(), []);

        $this->assertSame([], $report->violations);
        $this->assertSame(0, $report->overtimeMinutes);
    }

    public function testDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->checker->check(new DateTimeImmutable('2023-12-31'), []);
    }

    public function testNegativeOtherMonthsThrow(): void
    {
        $this->expectException(InvalidInput::class);
        $this->checker->check($this->date(), [], true, -1);
    }

    public function testReportCarriesRuleVersionAndSources(): void
    {
        $report = $this->checker->check($this->date(), []);

        $this->assertSame('working_hours', $report->rules[0]->item);
        $this->assertSame('2024-01-01', $report->rules[0]->effectiveFrom);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $report->rules[0]->sources[0]->sha256);
    }
}
