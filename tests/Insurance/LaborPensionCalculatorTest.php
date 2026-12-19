<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Insurance\LaborPensionCalculator;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LaborPensionCalculatorTest extends TestCase
{
    private LaborPensionCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new LaborPensionCalculator(FileRuleRepository::builtIn());
    }

    private function d(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    /**
     * @return array<string, array{int, string, int}>
     */
    public static function gradeBoundaries(): array
    {
        return [
            '116 below the first grade' => [1, '2027-01-15', 1500],
            '116 first grade upper edge' => [1500, '2027-01-15', 1500],
            '116 just above first grade' => [1501, '2027-01-15', 3000],
            '116 minimum wage grade edge' => [30900, '2027-01-15', 30900],
            '116 just above minimum wage grade' => [30901, '2027-01-15', 31800],
            '116 just below the ceiling grade' => [147900, '2027-01-15', 147900],
            '116 first wage with the top grade' => [147901, '2027-01-15', 150000],
            '116 far above the ceiling' => [900000, '2027-01-15', 150000],
            '115 minimum wage grade edge' => [29500, '2026-06-15', 29500],
            '115 grade that 116 no longer has' => [30000, '2026-06-15', 30300],
            '115 just above that grade' => [30301, '2026-06-15', 31800],
        ];
    }

    #[DataProvider('gradeBoundaries')]
    public function testContributionWageLookup(int $wage, string $date, int $expected): void
    {
        $this->assertSame($expected, $this->calculator->contributionWageFor($wage, $this->d($date))->amount());
    }

    public function testOfficialExampleOf36300At6Percent(): void
    {
        // Example in the Bureau of Labor Insurance guide: 36,300 at 6% is 2,178.
        $result = $this->calculator->calculate(36300, $this->d('2027-03-01'));

        $this->assertSame(2178, $result->employer->amount());
        $this->assertSame(0, $result->voluntary->amount());
        $this->assertSame(2178, $result->total->amount());
    }

    public function testGradeIsAppliedBeforeTheRate(): void
    {
        $this->assertSame(1854, $this->calculator->calculate(30000, $this->d('2027-01-15'))->employer->amount());
        $this->assertSame(1818, $this->calculator->calculate(30000, $this->d('2026-12-31'))->employer->amount());
    }

    public function testHalfDollarRoundsUp(): void
    {
        // 36,300 x 6.5% = 2,359.5
        $this->assertSame(2360, $this->calculator->calculate(36300, $this->d('2027-03-01'), 30, 65)->employer->amount());
    }

    public function testPartialMonthUsesThirtyDays(): void
    {
        // Joined on the 11th: 30 - 11 + 1 = 20 days. 36,300 x 6% x 20 / 30 = 1,452.
        $this->assertSame(1452, $this->calculator->calculate(36300, $this->d('2027-03-11'), 20)->employer->amount());
        // 19,047 x 6% x 7 / 30 = 266.658
        $this->assertSame(267, $this->calculator->calculate(19047, $this->d('2027-03-11'), 7)->employer->amount());
    }

    public function testTotalIsRoundedOnceAndVoluntaryIsTheRemainder(): void
    {
        // 1,500 at 6.5% = 97.5 -> 98 and at 0.5% = 7.5 -> 8 would add up to 106, but 7.0% of 1,500 is 105.
        $result = $this->calculator->calculate(1500, $this->d('2027-03-01'), 30, 65, 5);

        $this->assertSame(105, $result->total->amount());
        $this->assertSame(98, $result->employer->amount());
        $this->assertSame(7, $result->voluntary->amount());
    }

    public function testEmployerAndVoluntaryAlwaysAddUpToTheTotal(): void
    {
        foreach ([1500, 19047, 36300, 150000] as $wage) {
            foreach ([60, 65, 100] as $employerRate) {
                foreach ([0, 5, 25, 60] as $voluntaryRate) {
                    foreach ([30, 17, 1] as $days) {
                        $result = $this->calculator->calculate($wage, $this->d('2027-03-01'), $days, $employerRate, $voluntaryRate);
                        $this->assertSame($result->total->amount(), $result->employer->amount() + $result->voluntary->amount());
                    }
                }
            }
        }
    }

    public function testEmployerRateBelowSixPercentIsTreatedAsSixPercent(): void
    {
        $low = $this->calculator->calculate(36300, $this->d('2027-03-01'), 30, 0);
        $six = $this->calculator->calculate(36300, $this->d('2027-03-01'), 30, 60);

        $this->assertSame($six->employer->amount(), $low->employer->amount());
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function invalidInputs(): array
    {
        return [
            'zero days' => [0, 60, 0],
            'thirty one days' => [31, 60, 0],
            'negative voluntary rate' => [30, 60, -1],
            'voluntary rate above 6 percent' => [30, 60, 61],
            'employer rate above 100 percent' => [30, 1001, 0],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function testInvalidInputThrows(int $days, int $employerRate, int $voluntaryRate): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(36300, $this->d('2027-03-01'), $days, $employerRate, $voluntaryRate);
    }

    public function testNonPositiveWageThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(0, $this->d('2027-03-01'));
    }

    public function testResultCarriesLinesRuleVersionAndSources(): void
    {
        $result = $this->calculator->calculate(36300, $this->d('2027-03-01'), 30, 60, 30);

        $this->assertSame(['雇主提繳', '勞工自願提繳'], array_map(static fn ($line): string => $line->label, $result->lines));
        $this->assertSame('labor_pension', $result->rules[0]->item);
        $this->assertSame('2027-01-01', $result->rules[0]->effectiveFrom);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result->rules[0]->sources[0]->sha256);
    }

    public function testDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate(36300, $this->d('2023-12-31'));
    }

    public function testGradesFollowTheOfficialTableOfEachYearFrom2024(): void
    {
        $wage = static fn (self $t, int $actual, string $day): int => $t->calculator->calculate($actual, $t->d($day))->contributionWage->amount();

        $this->assertSame(27470, $wage($this, 27470, '2024-12-31'));
        $this->assertSame(27600, $wage($this, 27471, '2024-12-31'));
        $this->assertSame(27600, $wage($this, 27471, '2025-01-01'));
        $this->assertSame(28590, $wage($this, 27601, '2025-12-31'));
        $this->assertSame(28800, $wage($this, 28591, '2025-06-15'));
        $this->assertSame(150000, $wage($this, 200000, '2024-06-15'));
        $this->assertSame(150000, $wage($this, 200000, '2025-06-15'));
    }
}
