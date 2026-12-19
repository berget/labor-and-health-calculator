<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Insurance\HealthInsuranceCalculator;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Compares every row of the official 2024 to 2026 (113 to 115) burden tables: each insured
 * amount x employee with 0 to 3 dependents, employer and government.
 */
class HealthInsuranceGoldenTest extends TestCase
{
    /**
     * @return array<string, array{int, string, int}>
     */
    public static function tables(): array
    {
        return [
            '113 (2024)' => [113, '2024-06-15', 50],
            '114 (2025)' => [114, '2025-06-15', 59],
            '115 (2026)' => [115, '2026-06-15', 58],
        ];
    }

    #[DataProvider('tables')]
    public function testEveryRowMatchesTheOfficialTable(int $rocYear, string $day, int $rows): void
    {
        /** @var array<int, array{int, int, int, int, int, int}> $golden */
        $golden = require __DIR__ . '/../Golden/health_insurance_' . $rocYear . '.php';
        $calculator = new HealthInsuranceCalculator(FileRuleRepository::builtIn());
        $date = new DateTimeImmutable($day);

        $this->assertCount($rows, $golden);
        foreach ($golden as $insured => [$e0, $e1, $e2, $e3, $employer, $government]) {
            $actual = [];
            foreach ([0, 1, 2, 3] as $dependents) {
                $actual[] = $calculator->calculateForInsuredAmount($insured, $date, $dependents)->employee->amount();
            }
            $result = $calculator->calculateForInsuredAmount($insured, $date, 0);

            $this->assertSame([$e0, $e1, $e2, $e3], $actual, 'employee, insured amount ' . $insured);
            $this->assertSame($employer, $result->employer->amount(), 'employer, insured amount ' . $insured);
            $this->assertSame($government, $result->government->amount(), 'government, insured amount ' . $insured);
        }
    }
}
