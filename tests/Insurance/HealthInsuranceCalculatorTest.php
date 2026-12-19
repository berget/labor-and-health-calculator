<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Insurance\HealthInsuranceCalculator;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HealthInsuranceCalculatorTest extends TestCase
{
    private HealthInsuranceCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new HealthInsuranceCalculator(FileRuleRepository::builtIn());
    }

    private function date(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-06-15');
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function gradeBoundaries(): array
    {
        return [
            'far below the first grade' => [1, 29500],
            'first grade upper edge' => [29500, 29500],
            'just above first grade' => [29501, 30300],
            'second grade upper edge' => [30300, 30300],
            'just above second grade' => [30301, 31800],
            'top grade upper edge' => [303000, 303000],
            'just above the next to last grade' => [303001, 313000],
            'above the ceiling' => [999999, 313000],
        ];
    }

    #[DataProvider('gradeBoundaries')]
    public function testInsuredAmountLookup(int $salary, int $expected): void
    {
        $this->assertSame($expected, $this->calculator->insuredAmountFor($salary, $this->date())->amount());
    }

    public function testNonPositiveSalaryThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->insuredAmountFor(0, $this->date());
    }

    public function testSalaryIsMappedToTheGradeBeforeCalculating(): void
    {
        $result = $this->calculator->calculate(30000, $this->date(), 2);

        $this->assertSame(30300, $result->insuredAmount->amount());
        // 470 per person, rounded before multiplying by the head count
        $this->assertSame(1410, $result->employee->amount());
        $this->assertSame(1466, $result->employer->amount());
        $this->assertSame(244, $result->government->amount());
    }

    public function testDependentsAboveThreeAreCountedAsThree(): void
    {
        $three = $this->calculator->calculate(30000, $this->date(), 3);
        $five = $this->calculator->calculate(30000, $this->date(), 5);

        $this->assertSame($three->employee->amount(), $five->employee->amount());
        $this->assertSame(1880, $five->employee->amount());
    }

    public function testNegativeDependentsThrow(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculate(30000, $this->date(), -1);
    }

    public function testEmployeeIsRoundedBeforeMultiplyingByHeadCount(): void
    {
        // 31,800 x 5.17% x 30% = 493.2 -> 493 per head; rounding after multiplying by 4 would give 1,973.
        $this->assertSame(1972, $this->calculator->calculate(31800, $this->date(), 3)->employee->amount());
    }

    public function testResultCarriesLinesRuleVersionAndSources(): void
    {
        $result = $this->calculator->calculate(30000, $this->date(), 1);

        $this->assertSame(
            ['本人及眷屬', '投保單位', '政府補助'],
            array_map(static fn ($line): string => $line->label, $result->lines)
        );
        $this->assertSame('health_insurance', $result->rules[0]->item);
        $this->assertSame('2026-01-01', $result->rules[0]->effectiveFrom);
        $this->assertCount(2, $result->rules[0]->sources);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result->rules[0]->sources[0]->sha256);
    }

    public function testLastDayOfTheSupportedYearStillWorks(): void
    {
        $result = $this->calculator->calculate(30000, new DateTimeImmutable('2026-12-31'));

        $this->assertSame(30300, $result->insuredAmount->amount());
    }

    public function testYearWithoutOfficialDataThrowsInsteadOfGuessing(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate(30000, new DateTimeImmutable('2027-01-01'));
    }

    public function testRulesStartOn2024AndSwitchEachYear(): void
    {
        $this->assertSame(30300, $this->calculator->calculate(30000, new DateTimeImmutable('2024-01-01'))->insuredAmount->amount());
        $this->assertSame(30300, $this->calculator->calculate(30000, new DateTimeImmutable('2025-12-31'))->insuredAmount->amount());
        $this->assertSame(27470, $this->calculator->calculate(27000, new DateTimeImmutable('2024-12-31'))->insuredAmount->amount());
        $this->assertSame(28590, $this->calculator->calculate(27000, new DateTimeImmutable('2025-01-01'))->insuredAmount->amount());
        $this->assertSame(29500, $this->calculator->calculate(27000, new DateTimeImmutable('2026-01-01'))->insuredAmount->amount());
    }

    public function testTheDayBeforeTheFirstRuleThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->calculate(30000, new DateTimeImmutable('2023-12-31'));
    }

    public function testInsuredAmountNotOnTheLadderThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->calculateForInsuredAmount(30000, $this->date());
    }
}
