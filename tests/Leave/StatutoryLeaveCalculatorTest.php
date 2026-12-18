<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Leave;

use DateTimeImmutable;
use LaborAndHealthCalculator\Exception\NoRuleForDate;
use LaborAndHealthCalculator\Leave\LeaveType;
use LaborAndHealthCalculator\Leave\LeaveUnit;
use LaborAndHealthCalculator\Leave\StatutoryLeaveCalculator;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StatutoryLeaveCalculatorTest extends TestCase
{
    private StatutoryLeaveCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new StatutoryLeaveCalculator(FileRuleRepository::builtIn());
    }

    /**
     * @return array<string, array{LeaveType, string, int, LeaveUnit}>
     */
    public static function amounts(): array
    {
        $day = LeaveUnit::Day;
        $week = LeaveUnit::Week;

        return [
            // Marriage leave: 8 days, 14 days from 2026-10-01.
            'marriage, start of history' => [LeaveType::Marriage, '2024-01-01', 8, $day],
            'marriage, last day of the old rule' => [LeaveType::Marriage, '2026-09-30', 8, $day],
            'marriage, first day of the new rule' => [LeaveType::Marriage, '2026-10-01', 14, $day],
            'marriage, after the gender equality change' => [LeaveType::Marriage, '2027-01-01', 14, $day],
            // Bereavement, sick and personal leave do not change.
            'bereavement of a parent' => [LeaveType::BereavementParentOrSpouse, '2026-06-01', 8, $day],
            'bereavement of a grandparent' => [LeaveType::BereavementGrandparentOrChild, '2026-06-01', 6, $day],
            'bereavement of a sibling' => [LeaveType::BereavementSibling, '2026-06-01', 3, $day],
            'sick leave without hospital stay' => [LeaveType::SickLeave, '2026-06-01', 30, $day],
            'personal leave' => [LeaveType::PersonalLeave, '2026-06-01', 14, $day],
            // Maternity: old rule up to 2026-12-31, new rule from 2027-01-01.
            'childbirth, last day of the old rule' => [LeaveType::Maternity, '2026-12-31', 8, $week],
            'childbirth, first day of the new rule' => [LeaveType::Maternity, '2027-01-01', 14, $week],
            'miscarriage of three months or more, old' => [LeaveType::MiscarriageThreeMonthsOrMore, '2026-12-31', 4, $week],
            'miscarriage of three months or more, new' => [LeaveType::MiscarriageThreeMonthsOrMore, '2027-01-01', 4, $week],
            'miscarriage of two to three months, old' => [LeaveType::MiscarriageTwoToThreeMonths, '2026-12-31', 1, $week],
            'miscarriage of two to three months, new' => [LeaveType::MiscarriageTwoToThreeMonths, '2027-01-01', 2, $week],
            'miscarriage under two months, old' => [LeaveType::MiscarriageUnderTwoMonths, '2026-12-31', 5, $day],
            'miscarriage under two months, new' => [LeaveType::MiscarriageUnderTwoMonths, '2027-01-01', 10, $day],
            // Prenatal checkup leave keeps 7 days; paternity leave goes from 7 to 14.
            'prenatal checkup, old' => [LeaveType::PrenatalCheckup, '2026-12-31', 7, $day],
            'prenatal checkup, new' => [LeaveType::PrenatalCheckup, '2027-01-01', 7, $day],
            'paternity, old' => [LeaveType::Paternity, '2026-12-31', 7, $day],
            'paternity, new' => [LeaveType::Paternity, '2027-01-01', 14, $day],
            // Child care leave is new in 2027.
            'child care leave, before' => [LeaveType::ChildCare, '2026-12-31', 0, $day],
            'child care leave, after' => [LeaveType::ChildCare, '2027-01-01', 60, $day],
        ];
    }

    #[DataProvider('amounts')]
    public function testAmount(LeaveType $type, string $date, int $amount, LeaveUnit $unit): void
    {
        $entitlement = $this->calculator->entitlement($type, new DateTimeImmutable($date));

        $this->assertSame($amount, $entitlement->amount);
        $this->assertSame($unit, $entitlement->unit);
    }

    /**
     * @return array<string, array{LeaveType, string|null}>
     */
    public static function pay(): array
    {
        return [
            'marriage is paid in full' => [LeaveType::Marriage, '1/1'],
            'bereavement is paid in full' => [LeaveType::BereavementParentOrSpouse, '1/1'],
            'sick leave is paid at half' => [LeaveType::SickLeave, '1/2'],
            'personal leave is unpaid' => [LeaveType::PersonalLeave, '0/1'],
            'prenatal checkup is paid in full' => [LeaveType::PrenatalCheckup, '1/1'],
            'paternity is paid in full' => [LeaveType::Paternity, '1/1'],
            'maternity pay is not encoded' => [LeaveType::Maternity, null],
            'child care leave pay is not encoded' => [LeaveType::ChildCare, null],
        ];
    }

    #[DataProvider('pay')]
    public function testPayRatio(LeaveType $type, ?string $expected): void
    {
        $date = $type === LeaveType::ChildCare ? '2027-06-01' : '2026-06-01';
        $ratio = $this->calculator->entitlement($type, new DateTimeImmutable($date))->payRatio;

        if ($expected === null) {
            $this->assertNull($ratio);

            return;
        }
        [$n, $d] = array_map('intval', explode('/', $expected));
        $this->assertNotNull($ratio);
        $this->assertSame(0, $ratio->compareTo(Ratio::of($n, $d)));
    }

    public function testEntitlementCarriesRuleVersionAndSources(): void
    {
        $old = $this->calculator->entitlement(LeaveType::Marriage, new DateTimeImmutable('2026-09-30'));
        $new = $this->calculator->entitlement(LeaveType::Marriage, new DateTimeImmutable('2026-10-01'));

        $this->assertSame('2024-01-01', $old->rules[0]->effectiveFrom);
        $this->assertSame('2026-10-01', $new->rules[0]->effectiveFrom);
        $this->assertSame('2026-09-30', $old->rules[0]->effectiveTo);
        foreach ($new->rules[0]->sources as $source) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $source->sha256);
        }
        $this->assertGreaterThanOrEqual(2, count($new->rules[0]->sources));
    }

    public function testDateBeforeSupportedRangeThrows(): void
    {
        $this->expectException(NoRuleForDate::class);
        $this->calculator->entitlement(LeaveType::Marriage, new DateTimeImmutable('2023-12-31'));
    }
}
