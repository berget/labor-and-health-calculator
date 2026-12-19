<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Insurance\OccupationalAccidentCalculator;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OccupationalAccidentCalculatorTest extends TestCase
{
    private OccupationalAccidentCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new OccupationalAccidentCalculator(FileRuleRepository::builtIn());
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
            '116 below first grade' => [20000, '2027-01-15', 30900],
            '116 first grade edge' => [30900, '2027-01-15', 30900],
            '116 just above first grade' => [30901, '2027-01-15', 31800],
            '116 labor insurance ceiling is not the ceiling here' => [45801, '2027-01-15', 48200],
            '116 last bounded grade' => [69800, '2027-01-15', 69800],
            '116 top grade' => [69801, '2027-01-15', 72800],
            '116 far above the ceiling' => [500000, '2027-01-15', 72800],
            '115 first grade edge' => [29500, '2026-06-15', 29500],
            '115 second grade' => [29501, '2026-06-15', 30300],
            '115 top grade' => [80000, '2026-06-15', 72800],
        ];
    }

    #[DataProvider('gradeBoundaries')]
    public function testInsuredSalaryLookup(int $salary, string $date, int $expected): void
    {
        $this->assertSame($expected, $this->calculator->insuredSalaryFor($salary, $this->d($date))->amount());
    }

    public function testTheEmployerPaysTheWholePremiumFromBothRates(): void
    {
        // 30,900 x 0.21% = 64.89 -> 65; 30,900 x 0.05% = 15.45 -> 15
        $result = $this->calculator->calculate(30000, $this->d('2027-01-15'), Ratio::of(21, 10000), Ratio::of(5, 10000));

        $this->assertSame(30900, $result->insuredSalary->amount());
        $this->assertSame(['行業別災害保險費', '上下班災害保險費'], array_map(static fn ($line): string => $line->label, $result->lines));
        $this->assertSame([65, 15], array_map(static fn ($line): int => $line->amount->amount(), $result->lines));
        $this->assertSame(80, $result->employer->amount());
    }

    public function testSalaryAboveLaborInsuranceCeilingStillUsesTheAccidentLadder(): void
    {
        // 72,800 x 0.21% = 152.88 -> 153
        $result = $this->calculator->calculate(80000, $this->d('2027-01-15'), Ratio::of(21, 10000), Ratio::of(0));

        $this->assertSame(72800, $result->insuredSalary->amount());
        $this->assertSame(153, $result->employer->amount());
    }

    public function testPartialMonthIsProratedOverThirtyDays(): void
    {
        // 30,900 x 0.21% x 15 / 30 = 32.445 -> 32
        $result = $this->calculator->calculate(30000, $this->d('2027-01-15'), Ratio::of(21, 10000), Ratio::of(0), 15);

        $this->assertSame(32, $result->employer->amount());
    }

    public function testNegativeRateThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(30000, $this->d('2027-01-15'), Ratio::of(-1, 100), Ratio::of(0));
    }

    public function testInvalidDaysAndSalaryThrow(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(30000, $this->d('2027-01-15'), Ratio::of(1, 100), Ratio::of(0), 31);
    }

    public function testNonPositiveSalaryThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(0, $this->d('2027-01-15'), Ratio::of(1, 100), Ratio::of(0));
    }

    public function testResultCarriesRuleVersionAndSources(): void
    {
        $result = $this->calculator->calculate(30000, $this->d('2026-12-31'), Ratio::of(1, 100), Ratio::of(0));

        $this->assertSame('occupational_accident', $result->rules[0]->item);
        $this->assertSame('2026-01-01', $result->rules[0]->effectiveFrom);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result->rules[0]->sources[0]->sha256);
    }

    public function testRoundingModeCanBeChosenByTheCaller(): void
    {
        // 30,300 x 1.1% = 333.3 for the industry component, 30,300 x 0.1% = 30.3 for commuting.
        $rates = [Ratio::of(11, 1000), Ratio::of(1, 1000)];
        $date = $this->d('2026-06-15');

        $this->assertSame(363, $this->calculator->calculate(30000, $date, ...$rates)->employer->amount());
        $this->assertSame(363, $this->calculator->calculate(30000, $date, ...$rates, rounding: Rounding::Nearest)->employer->amount());
        $this->assertSame(365, $this->calculator->calculate(30000, $date, ...$rates, rounding: Rounding::Ceiling)->employer->amount());
        $this->assertSame(363, $this->calculator->calculate(30000, $date, ...$rates, rounding: Rounding::Floor)->employer->amount());
        $ceiling = $this->calculator->calculate(30000, $date, ...$rates, rounding: Rounding::Ceiling);
        $this->assertSame([334, 31], array_map(static fn ($line): int => $line->amount->amount(), $ceiling->lines));
    }

    public function testDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate(30000, $this->d('2023-12-31'), Ratio::of(1, 100), Ratio::of(0));
    }

    public function testGradesFollowTheOfficialTableOfEachYearFrom2024(): void
    {
        $grade = fn (int $salary, string $day): int => $this->calculator
            ->calculate($salary, $this->d($day), Ratio::of(1, 100), Ratio::of(0))->insuredSalary->amount();

        $this->assertSame(27470, $grade(27000, '2024-12-31'));
        $this->assertSame(27600, $grade(27471, '2024-12-31'));
        $this->assertSame(72800, $grade(80000, '2024-06-15'));
        $this->assertSame(28590, $grade(27000, '2025-01-01'));
        $this->assertSame(28800, $grade(28591, '2025-12-31'));
        $this->assertSame(72800, $grade(80000, '2025-06-15'));
    }
}
