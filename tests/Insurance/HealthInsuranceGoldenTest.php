<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Tests\Insurance;

use DateTimeImmutable;
use LaborAndHealthCalculator\Insurance\HealthInsuranceCalculator;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use PHPUnit\Framework\TestCase;

/**
 * Compares every row of the official 2026 (115) burden table: 58 insured amounts x
 * employee with 0 to 3 dependents, employer and government.
 */
class HealthInsuranceGoldenTest extends TestCase
{
    public function testEveryRowMatchesTheOfficialTable(): void
    {
        /** @var array<int, array{int, int, int, int, int, int}> $golden */
        $golden = require __DIR__ . '/../Golden/health_insurance_115.php';
        $calculator = new HealthInsuranceCalculator(FileRuleRepository::builtIn());
        $date = new DateTimeImmutable('2026-06-15');

        $this->assertCount(58, $golden);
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
