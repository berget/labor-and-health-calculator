<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Insurance\LaborInsuranceCalculator;
use LaborAndHealthCalculator\Insurance\LaborInsuranceInput;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LaborInsuranceCalculatorTest extends TestCase
{
    private LaborInsuranceCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new LaborInsuranceCalculator(FileRuleRepository::builtIn());
    }

    private function input(int $salary, string $date, int $days = 30, bool $employment = true): LaborInsuranceInput
    {
        return new LaborInsuranceInput($salary, new DateTimeImmutable($date), $days, $employment);
    }

    public function testRepresentativeValuesFor116(): void
    {
        $low = $this->calculator->calculate($this->input(30900, '2027-01-15'));
        $high = $this->calculator->calculate($this->input(45800, '2027-01-15'));

        $this->assertSame([804, 2812], [$low->employee->amount(), $low->employer->amount()]);
        $this->assertSame([1191, 4168], [$high->employee->amount(), $high->employer->amount()]);
    }

    public function testMonthlySalaryIsMappedToTheGradeBeforeCalculating(): void
    {
        $result = $this->calculator->calculate($this->input(30000, '2027-01-15'));

        $this->assertSame(30900, $result->insuredSalary->amount());
        $this->assertSame([804, 2812], [$result->employee->amount(), $result->employer->amount()]);
    }

    /**
     * @return array<string, array{int, string, int}>
     */
    public static function gradeBoundaries(): array
    {
        return [
            '116 below the first grade' => [20000, '2027-01-15', 30900],
            '116 first grade upper edge' => [30900, '2027-01-15', 30900],
            '116 just above first grade' => [30901, '2027-01-15', 31800],
            '116 second grade upper edge' => [31800, '2027-01-15', 31800],
            '116 just above second grade' => [31801, '2027-01-15', 33300],
            '116 ninth grade upper edge' => [43900, '2027-01-15', 43900],
            '116 just above ninth grade' => [43901, '2027-01-15', 45800],
            '116 above the ceiling' => [200000, '2027-01-15', 45800],
            '115 first grade upper edge' => [29500, '2026-06-15', 29500],
            '115 just above first grade' => [29501, '2026-06-15', 30300],
            '115 second grade upper edge' => [30300, '2026-06-15', 30300],
            '115 just above second grade' => [30301, '2026-06-15', 31800],
            '115 above the ceiling' => [45801, '2026-06-15', 45800],
            '115 below the first grade' => [1, '2026-06-15', 29500],
        ];
    }

    #[DataProvider('gradeBoundaries')]
    public function testGradeLookup(int $salary, string $date, int $expectedGrade): void
    {
        $this->assertSame(
            $expectedGrade,
            $this->calculator->insuredSalaryFor($salary, new DateTimeImmutable($date))->amount()
        );
    }

    public function testGradeChangesAcrossTheYearBoundary(): void
    {
        $before = $this->calculator->insuredSalaryFor(30000, new DateTimeImmutable('2026-12-31'));
        $after = $this->calculator->insuredSalaryFor(30000, new DateTimeImmutable('2027-01-01'));

        $this->assertSame(30300, $before->amount());
        $this->assertSame(30900, $after->amount());
    }

    public function testWithoutEmploymentInsuranceOnlyOrdinaryAccidentIsCharged(): void
    {
        $with = $this->calculator->calculate($this->input(30900, '2027-01-15'));
        $without = $this->calculator->calculate($this->input(30900, '2027-01-15', 30, false));

        // Official figure recorded in the design notes: 742 / 2,596 before adding 62 / 216 for employment insurance.
        $this->assertSame([742, 2596], [$without->employee->amount(), $without->employer->amount()]);
        $this->assertCount(4, $with->lines);
        $this->assertCount(2, $without->lines);
    }

    public function testResultCarriesLinesRuleVersionAndSources(): void
    {
        $result = $this->calculator->calculate($this->input(30900, '2027-01-15'));

        $this->assertSame(
            ['普通事故保險費（本人）', '普通事故保險費（單位）', '就業保險費（本人）', '就業保險費（單位）'],
            array_map(static fn ($line): string => $line->label, $result->lines)
        );
        $this->assertSame([742, 2596, 62, 216], array_map(static fn ($line): int => $line->amount->amount(), $result->lines));
        $this->assertCount(1, $result->rules);
        $this->assertSame('labor_insurance', $result->rules[0]->item);
        $this->assertSame('2027-01-01', $result->rules[0]->effectiveFrom);
        $this->assertNotEmpty($result->rules[0]->sources);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result->rules[0]->sources[0]->sha256);
    }

    public function testRulesDifferAcrossTheYearBoundary(): void
    {
        $before = $this->calculator->calculate($this->input(30900, '2026-12-31'));
        $after = $this->calculator->calculate($this->input(30900, '2027-01-01'));

        $this->assertSame('2026-01-01', $before->rules[0]->effectiveFrom);
        $this->assertSame('2027-01-01', $after->rules[0]->effectiveFrom);
        $this->assertNotSame($before->employee->amount(), $after->employee->amount());
    }

    public function testDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate($this->input(30900, '2023-12-31'));
    }

    public function testRulesSwitchEachYearFrom2024(): void
    {
        $this->assertSame(27470, $this->calculator->calculate($this->input(27000, '2024-12-31'))->insuredSalary->amount());
        $this->assertSame(28590, $this->calculator->calculate($this->input(27000, '2025-01-01'))->insuredSalary->amount());
        $this->assertSame(29500, $this->calculator->calculate($this->input(27000, '2026-01-01'))->insuredSalary->amount());
    }

    #[DataProvider('invalidDays')]
    public function testInsuredDaysOutsideOneToThirtyThrow(int $days): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate($this->input(30900, '2027-01-15', $days));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidDays(): array
    {
        return ['zero' => [0], 'thirty one' => [31], 'negative' => [-1]];
    }

    public function testNonPositiveSalaryThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate($this->input(0, '2027-01-15'));
    }

    public function testInsuredSalaryNotOnTheLadderThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculateForInsuredSalary(30000, new DateTimeImmutable('2027-01-15'));
    }
}
