<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use LaborAndHealthCalculator\Severance\PensionScheme;
use LaborAndHealthCalculator\Severance\SeveranceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SeveranceCalculatorTest extends TestCase
{
    private SeveranceCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new SeveranceCalculator(FileRuleRepository::builtIn());
    }

    private function d(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function notice(): array
    {
        return [
            // hire date, last day of work, days of notice required
            'under three months' => ['2026-09-18', '2026-12-16', 0],
            'exactly three months' => ['2026-09-18', '2026-12-17', 10],
            'eleven months' => ['2026-01-18', '2026-12-17', 10],
            'exactly one year' => ['2025-12-18', '2026-12-17', 20],
            'two years and a bit' => ['2024-06-01', '2026-12-17', 20],
            'one day short of three years' => ['2023-12-18', '2026-12-16', 20],
            'exactly three years' => ['2023-12-18', '2026-12-17', 30],
            'many years' => ['2005-07-01', '2026-12-17', 30],
        ];
    }

    #[DataProvider('notice')]
    public function testNoticeDays(string $hire, string $last, int $days): void
    {
        $this->assertSame($days, $this->calculator->noticeDays($this->d($hire), $this->d($last)));
    }

    public function testNoticePayIsTheHigherOfMonthlyWageOver30AndTheAverageWage(): void
    {
        // The Ministry's example: 30,000 a month, 20 days, an average wage of 1,100 a day gives 22,000.
        $date = $this->d('2026-12-17');
        $this->assertSame(22000, $this->calculator->noticePay(30000, Ratio::of(1100), 20, 20, $date, Rounding::Nearest)->amount());
        // An average wage of 900 is below 1,000 (30,000 / 30), so 1,000 a day applies.
        $this->assertSame(20000, $this->calculator->noticePay(30000, Ratio::of(900), 20, 20, $date, Rounding::Nearest)->amount());
    }

    public function testNoticePayOnlyCoversTheDaysNotGiven(): void
    {
        $this->assertSame(
            12000,
            $this->calculator->noticePay(30000, Ratio::of(900), 20, 12, $this->d('2026-12-17'), Rounding::Nearest)->amount()
        );
    }

    public function testNoticePayRoundsOnceWithTheCallersMode(): void
    {
        // 30,001 / 30 * 7 = 7,000.23
        $date = $this->d('2026-12-17');
        $this->assertSame(7001, $this->calculator->noticePay(30001, Ratio::of(10), 10, 7, $date, Rounding::Ceiling)->amount());
        $this->assertSame(7000, $this->calculator->noticePay(30001, Ratio::of(10), 10, 7, $date, Rounding::Nearest)->amount());
    }

    public function testNoticePayRejectsMoreDaysThanRequired(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->noticePay(30000, Ratio::of(900), 20, 21, $this->d('2026-12-17'), Rounding::Nearest);
    }

    public function testOldSystemSeveranceIsOneMonthPerYearAndAnyRemainderDayCountsAMonth(): void
    {
        // Daily average 1,200 is 36,000 a month. Service 6 years 9 months 18 days: (72 + 9 + 1) / 12 = 6 5/6.
        $result = $this->calculator->severance(
            $this->d('2020-03-01'),
            $this->d('2026-12-18'),
            Ratio::of(1200),
            PensionScheme::old(),
        );

        $this->assertSame(246000, $result->total->amount());
        $this->assertSame(246000, $result->oldAmount->amount());
        $this->assertSame(0, $result->newAmount->amount());
        $this->assertSame(0, $result->oldBase?->compareTo(Ratio::of(82, 12)));
        $this->assertNull($result->newBase);
    }

    public function testOldSystemWithNoRemainderDaysAddsNoMonth(): void
    {
        // 2 years 0 months 0 days: 24 months exactly.
        $result = $this->calculator->severance($this->d('2024-12-18'), $this->d('2026-12-17'), Ratio::of(1200), PensionScheme::old());

        $this->assertSame(0, $result->oldBase?->compareTo(Ratio::of(2)));
        $this->assertSame(72000, $result->total->amount());
    }

    public function testNewSystemSeveranceIsHalfAMonthPerYearInDays(): void
    {
        // 6 years 9 months 18 days: (2160 + 270 + 18) / 720 = 3.4 bases.
        $result = $this->calculator->severance(
            $this->d('2020-03-01'),
            $this->d('2026-12-18'),
            Ratio::of(1200),
            PensionScheme::new(),
        );

        $this->assertSame(122400, $result->total->amount());
        $this->assertSame(0, $result->newBase?->compareTo(Ratio::of(2448, 720)));
        $this->assertNull($result->oldBase);
    }

    public function testNewSystemPartialYear(): void
    {
        // 6 months and 1 day: (180 + 1) / 720 of 36,000 is 9,050.
        $result = $this->calculator->severance($this->d('2026-06-18'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::new());

        $this->assertSame(9050, $result->total->amount());
    }

    public function testNewSystemSeveranceStopsAtSixBases(): void
    {
        $result = $this->calculator->severance($this->d('2000-01-10'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::new());

        $this->assertSame(0, $result->newBase?->compareTo(Ratio::of(6)));
        $this->assertSame(216000, $result->total->amount());
    }

    public function testMixedServiceSplitsAtTheDayTheNewSystemWasChosen(): void
    {
        // Old: 2000-01-10 to 2005-06-30 is 5 years 5 months 21 days: (60 + 5 + 1) / 12 = 5.5 bases = 198,000.
        // New: 2005-07-01 to 2026-12-18 is well over 12 years, so 6 bases = 216,000.
        $result = $this->calculator->severance(
            $this->d('2000-01-10'),
            $this->d('2026-12-18'),
            Ratio::of(1200),
            PensionScheme::mixed($this->d('2005-07-01')),
        );

        $this->assertSame(198000, $result->oldAmount->amount());
        $this->assertSame(216000, $result->newAmount->amount());
        $this->assertSame(414000, $result->total->amount());
        $this->assertSame(5, $result->oldService?->years);
        $this->assertSame(21, $result->newService?->years);
    }

    public function testMixedWithTheNewSystemFromTheHireDateIsAllNew(): void
    {
        $mixed = $this->calculator->severance($this->d('2020-03-01'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::mixed($this->d('2020-03-01')));
        $new = $this->calculator->severance($this->d('2020-03-01'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::new());

        $this->assertSame($new->total->amount(), $mixed->total->amount());
        $this->assertNull($mixed->oldService);
    }

    public function testMixedWithTheNewSystemAfterTheLastDayIsAllOld(): void
    {
        $mixed = $this->calculator->severance($this->d('2020-03-01'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::mixed($this->d('2026-12-19')));
        $old = $this->calculator->severance($this->d('2020-03-01'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::old());

        $this->assertSame($old->total->amount(), $mixed->total->amount());
        $this->assertNull($mixed->newService);
    }

    public function testEachSystemIsRoundedSeparatelyThenAdded(): void
    {
        // Daily 300,001 / 300 is 30,000.1 a month. Old 5.5 bases = 165,000.55 and new 6 bases = 180,000.6.
        // Rounded to nearest one by one that is 165,001 + 180,001 = 345,002; rounding the 345,001.15 sum would give 345,001.
        $daily = Ratio::of(300001, 300);
        $scheme = PensionScheme::mixed($this->d('2005-07-01'));
        $nearest = $this->calculator->severance($this->d('2000-01-10'), $this->d('2026-12-18'), $daily, $scheme, Rounding::Nearest);

        $this->assertSame(165001, $nearest->oldAmount->amount());
        $this->assertSame(180001, $nearest->newAmount->amount());
        $this->assertSame(345002, $nearest->total->amount());
    }

    public function testCeilingIsTheDefault(): void
    {
        $daily = Ratio::of(300001, 300);
        $result = $this->calculator->severance($this->d('2000-01-10'), $this->d('2026-12-18'), $daily, PensionScheme::mixed($this->d('2005-07-01')));

        $this->assertSame(165001, $result->oldAmount->amount());
        $this->assertSame(180001, $result->newAmount->amount());
    }

    public function testTerminationBeforeHireThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->severance($this->d('2026-12-18'), $this->d('2026-12-17'), Ratio::of(1200), PensionScheme::old());
    }

    public function testNegativeAverageWageThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->severance($this->d('2020-03-01'), $this->d('2026-12-18'), Ratio::of(-1), PensionScheme::old());
    }

    public function testResultCarriesRuleVersionAndSources(): void
    {
        $result = $this->calculator->severance($this->d('2020-03-01'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::new());

        $this->assertSame('severance', $result->rules[0]->item);
        $this->assertSame('2024-01-01', $result->rules[0]->effectiveFrom);
        foreach ($result->rules[0]->sources as $source) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $source->sha256);
        }
    }

    public function testTerminationBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->severance($this->d('2020-03-01'), $this->d('2023-12-31'), Ratio::of(1200), PensionScheme::old());
    }
}
