<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Severance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use LaborAndHealthCalculator\Severance\LaborStandardsRetirementCalculator;
use LaborAndHealthCalculator\Severance\PensionScheme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LaborStandardsRetirementCalculatorTest extends TestCase
{
    private LaborStandardsRetirementCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new LaborStandardsRetirementCalculator(FileRuleRepository::builtIn());
    }

    private function d(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function bases(): array
    {
        return [
            // hire date, last day, bases
            'twelve years exactly' => ['2014-12-18', '2026-12-17', 24],
            'five months over is half a year' => ['2014-07-18', '2026-12-17', 25],
            'one day over is half a year' => ['2014-12-18', '2026-12-18', 25],
            'six months over is a whole year' => ['2014-06-18', '2026-12-17', 26],
            'fifteen years exactly' => ['2011-12-18', '2026-12-17', 30],
            'sixteen years' => ['2010-12-18', '2026-12-17', 31],
            'half a year past fifteen' => ['2011-06-18', '2026-12-17', 31],
            'thirty years reaches the limit' => ['1996-12-18', '2026-12-17', 45],
            'thirty five years stays at the limit' => ['1991-12-18', '2026-12-17', 45],
        ];
    }

    #[DataProvider('bases')]
    public function testBases(string $hire, string $last, int $bases): void
    {
        $result = $this->calculator->pension($this->d($hire), $this->d($last), Ratio::of(1200), PensionScheme::old());

        $this->assertSame(0, $result->bases->compareTo(Ratio::of($bases)));
        $this->assertSame($bases * 36000, $result->amount->amount());
    }

    public function testHalfYearOverFifteenYearsAddsHalfABase(): void
    {
        // 15 years 1 day: 15.5 years, 30 bases for 15 years plus half a base.
        $result = $this->calculator->pension($this->d('2011-12-18'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::old());

        $this->assertSame(0, $result->bases->compareTo(Ratio::of(61, 2)));
        $this->assertSame(1098000, $result->amount->amount());
    }

    public function testDutyRelatedDisabilityAddsTwentyPercent(): void
    {
        // 12 years: 24 bases at 36,000 is 864,000 and 20% more is 1,036,800.
        $result = $this->calculator->pension($this->d('2014-12-18'), $this->d('2026-12-17'), Ratio::of(1200), PensionScheme::old(), true);

        $this->assertSame(1036800, $result->amount->amount());
        $this->assertTrue($result->disabilityIncrease);
    }

    public function testMixedServiceCountsOnlyTheOldSystemYears(): void
    {
        // 2000-01-10 to 2005-06-30 is 5 years 5 months 21 days, which counts as 5.5 years: 11 bases.
        $result = $this->calculator->pension(
            $this->d('2000-01-10'),
            $this->d('2026-12-18'),
            Ratio::of(1200),
            PensionScheme::mixed($this->d('2005-07-01'))
        );

        $this->assertSame(396000, $result->amount->amount());
    }

    public function testAllNewSystemHasNoOldPension(): void
    {
        $result = $this->calculator->pension($this->d('2010-01-01'), $this->d('2026-12-18'), Ratio::of(1200), PensionScheme::new());

        $this->assertSame(0, $result->amount->amount());
        $this->assertSame(0, $result->bases->compareTo(Ratio::of(0)));
    }

    public function testRoundingModeIsChosenByTheCaller(): void
    {
        // Daily 1,000.01 a day: 30,000.3 a month, 24 bases is 720,007.2.
        $daily = Ratio::of(100001, 100);
        $ceiling = $this->calculator->pension($this->d('2014-12-18'), $this->d('2026-12-17'), $daily, PensionScheme::old(), false, Rounding::Ceiling);
        $nearest = $this->calculator->pension($this->d('2014-12-18'), $this->d('2026-12-17'), $daily, PensionScheme::old(), false, Rounding::Nearest);

        $this->assertSame(720008, $ceiling->amount->amount());
        $this->assertSame(720007, $nearest->amount->amount());
    }

    public function testTerminationBeforeHireThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->pension($this->d('2026-12-18'), $this->d('2026-12-17'), Ratio::of(1200), PensionScheme::old());
    }

    public function testResultCarriesRuleVersionAndSources(): void
    {
        $result = $this->calculator->pension($this->d('2014-12-18'), $this->d('2026-12-17'), Ratio::of(1200), PensionScheme::old());

        $this->assertSame('labor_standards_retirement', $result->rules[0]->item);
        $this->assertSame('2024-01-01', $result->rules[0]->effectiveFrom);
    }

    public function testRetirementBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->pension($this->d('2010-01-01'), $this->d('2023-12-31'), Ratio::of(1200), PensionScheme::old());
    }
}
