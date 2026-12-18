<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Leave;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\InvalidInput;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Leave\AnnualLeaveCalculator;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AnnualLeaveCalculatorTest extends TestCase
{
    private AnnualLeaveCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new AnnualLeaveCalculator(FileRuleRepository::builtIn());
    }

    private function d(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    /**
     * @return array<string, array{string, string, int, string|null}>
     */
    public static function entitlements(): array
    {
        return [
            // hire date, as-of date, days, granted on
            'day before six months' => ['2026-01-15', '2026-07-14', 0, null],
            'six months complete, day after' => ['2026-01-15', '2026-07-15', 3, '2026-07-15'],
            'still the six month grant a day before one year' => ['2026-01-15', '2027-01-14', 3, '2026-07-15'],
            'one year' => ['2026-01-15', '2027-01-15', 7, '2027-01-15'],
            'two years' => ['2026-01-15', '2028-01-15', 10, '2028-01-15'],
            'three years' => ['2026-01-15', '2029-01-15', 14, '2029-01-15'],
            'four years stays at 14' => ['2026-01-15', '2030-01-15', 14, '2030-01-15'],
            'five years' => ['2026-01-15', '2031-01-15', 15, '2031-01-15'],
            'nine years' => ['2026-01-15', '2035-01-15', 15, '2035-01-15'],
            'ten years' => ['2026-01-15', '2036-01-15', 16, '2036-01-15'],
            'eleven years' => ['2026-01-15', '2037-01-15', 17, '2037-01-15'],
            'twenty four years reaches the cap' => ['2026-01-15', '2050-01-15', 30, '2050-01-15'],
            'twenty five years stays at the cap' => ['2026-01-15', '2051-01-15', 30, '2051-01-15'],
            'thirty years stays at the cap' => ['2026-01-15', '2056-06-01', 30, '2056-01-15'],
            'hired on the 31st, six months ends on the last day of a shorter month' => ['2026-08-31', '2027-03-01', 3, '2027-03-01'],
            'hired on the 31st, the last day of that month is not enough' => ['2026-08-31', '2027-02-28', 0, null],
            'hired on 29 February, one year ends on 28 February' => ['2028-02-29', '2029-03-01', 7, '2029-03-01'],
            'hired on 29 February, 28 February is not enough' => ['2028-02-29', '2029-02-28', 3, '2028-08-29'],
            'hired on 29 February, four years later has the day again' => ['2028-02-29', '2032-02-29', 14, '2032-02-29'],
        ];
    }

    #[DataProvider('entitlements')]
    public function testEntitlement(string $hire, string $asOf, int $days, ?string $grantedOn): void
    {
        $result = $this->calculator->entitlement($this->d($hire), $this->d($asOf));

        $this->assertSame($days, $result->days);
        $this->assertSame($grantedOn, $result->grantedOn?->format('Y-m-d'));
    }

    public function testEntitlementReportsTheServiceMonthsOfTheGrant(): void
    {
        $this->assertSame(6, $this->calculator->entitlement($this->d('2026-01-15'), $this->d('2026-08-01'))->serviceMonths);
        $this->assertSame(120, $this->calculator->entitlement($this->d('2026-01-15'), $this->d('2036-01-15'))->serviceMonths);
        $this->assertSame(0, $this->calculator->entitlement($this->d('2026-01-15'), $this->d('2026-02-01'))->serviceMonths);
    }

    public function testEntitlementCarriesRuleVersionAndSources(): void
    {
        $result = $this->calculator->entitlement($this->d('2026-01-15'), $this->d('2027-01-15'));

        $this->assertSame('annual_leave', $result->rules[0]->item);
        $this->assertSame('2024-01-01', $result->rules[0]->effectiveFrom);
        $this->assertGreaterThanOrEqual(2, count($result->rules[0]->sources));
        foreach ($result->rules[0]->sources as $source) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $source->sha256);
        }
    }

    public function testAsOfDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->entitlement($this->d('2015-01-01'), $this->d('2023-12-31'));
    }

    public function testAsOfBeforeHireDateThrows(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->entitlement($this->d('2026-06-01'), $this->d('2026-05-31'));
    }

    public function testAsOfOnTheHireDateIsFineAndGivesNothing(): void
    {
        $this->assertSame(0, $this->calculator->entitlement($this->d('2026-06-01'), $this->d('2026-06-01'))->days);
    }

    public function testUnusedLeavePayIsMonthlyWageOver30PerDay(): void
    {
        // 36,000 / 30 = 1,200 per day
        $this->assertSame(6000, $this->calculator->unusedLeavePay(36000, Ratio::of(5), $this->d('2026-12-31'), Rounding::Nearest)->amount());
        $this->assertSame(1800, $this->calculator->unusedLeavePay(36000, Ratio::of(3, 2), $this->d('2026-12-31'), Rounding::Nearest)->amount());
        $this->assertSame(0, $this->calculator->unusedLeavePay(36000, Ratio::of(0), $this->d('2026-12-31'), Rounding::Nearest)->amount());
    }

    public function testUnusedLeavePayRoundsOnceWithTheCallersMode(): void
    {
        // 31,000 / 30 * 2 = 2,066.66...
        $date = $this->d('2026-12-31');
        $this->assertSame(2067, $this->calculator->unusedLeavePay(31000, Ratio::of(2), $date, Rounding::Nearest)->amount());
        $this->assertSame(2067, $this->calculator->unusedLeavePay(31000, Ratio::of(2), $date, Rounding::Ceiling)->amount());
        $this->assertSame(2066, $this->calculator->unusedLeavePay(31000, Ratio::of(2), $date, Rounding::Floor)->amount());
    }

    public function testUnusedLeavePayRejectsBadInput(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->unusedLeavePay(0, Ratio::of(1), $this->d('2026-12-31'), Rounding::Nearest);
    }

    public function testNegativeUnusedDaysThrow(): void
    {
        $this->expectException(InvalidInput::class);
        $this->calculator->unusedLeavePay(36000, Ratio::of(-1), $this->d('2026-12-31'), Rounding::Nearest);
    }

    public function testUnusedLeavePayBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->unusedLeavePay(36000, Ratio::of(1), $this->d('2023-12-31'), Rounding::Nearest);
    }
}
