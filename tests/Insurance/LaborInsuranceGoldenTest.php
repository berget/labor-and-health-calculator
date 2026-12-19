<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Insurance\LaborInsuranceCalculator;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Compares every cell of the official premium-sharing tables
 * (28 insured salary grades x 1-30 insured days x employee and employer).
 */
class LaborInsuranceGoldenTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function tables(): array
    {
        return [
            '113 with employment insurance' => ['labor_insurance_113_with_employment.php', '2024-06-15', true],
            '113 without employment insurance' => ['labor_insurance_113_without_employment.php', '2024-06-15', false],
            '114 with employment insurance' => ['labor_insurance_114_with_employment.php', '2025-06-15', true],
            '114 without employment insurance' => ['labor_insurance_114_without_employment.php', '2025-06-15', false],
            '115 with employment insurance' => ['labor_insurance_115_with_employment.php', '2026-06-15', true],
            '115 without employment insurance' => ['labor_insurance_115_without_employment.php', '2026-06-15', false],
            '116 without employment insurance' => ['labor_insurance_116_without_employment.php', '2027-06-15', false],
            '116 with employment insurance' => ['labor_insurance_116_with_employment.php', '2027-06-15', true],
        ];
    }

    #[DataProvider('tables')]
    public function testEveryCellMatchesTheOfficialTable(string $file, string $date, bool $employmentInsured): void
    {
        /** @var array<int, array<int, array{int, int}>> $golden */
        $golden = require __DIR__ . '/../Golden/' . $file;
        $calculator = new LaborInsuranceCalculator(FileRuleRepository::builtIn());

        $this->assertCount(28, $golden);
        $checked = 0;
        foreach ($golden as $insuredSalary => $byDays) {
            $this->assertCount(30, $byDays);
            foreach ($byDays as $days => [$employee, $employer]) {
                $result = $calculator->calculateForInsuredSalary(
                    $insuredSalary,
                    new DateTimeImmutable($date),
                    $days,
                    $employmentInsured
                );
                $this->assertSame(
                    [$employee, $employer],
                    [$result->employee->amount(), $result->employer->amount()],
                    sprintf('insured salary %d, %d days', $insuredSalary, $days)
                );
                $checked++;
            }
        }
        $this->assertSame(840, $checked);
    }
}
