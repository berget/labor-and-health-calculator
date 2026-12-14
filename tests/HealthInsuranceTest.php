<?php

use LaborAndHealthCalculator\HealthInsurance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Characterization tests: they pin down what the code does today, not what is correct.
 * "Known wrong" notes name the task that is expected to change the behaviour.
 */
class HealthInsuranceTest extends TestCase
{
    // Mirrors the README example, which reuses the labor insurance ratios and salary range.
    // Known wrong (LH-T05): health insurance has its own ratios and its own grade table.
    private const CONFIG = [
        '2025' => [
            'min_insured_salary' => 28590,
            'max_insured_salary' => 45800,
            'employee_ratio' => 0.2,
            'employer_ratio' => 0.7,
            'health_insurance_rate' => 0.0517,
            'dependent_limit' => 3,
            'average_dependents' => 1.57,
        ],
    ];

    /**
     * Known wrong (LH-T05): premiums are not rounded to whole NTD.
     *
     * @return array<string, array{int, int, int, float, float}>
     */
    public static function cases(): array
    {
        return [
            'no dependents' => [30000, 0, 30000, 310.2, 1704.549],
            'two dependents' => [30000, 2, 30000, 930.6, 1704.549],
            'dependents above limit' => [30000, 5, 30000, 1240.8, 1704.549],
            // Known wrong (LH-T05): negative dependents are accepted and zero the employee fee.
            'negative dependents' => [30000, -1, 30000, 0.0, 1704.549],
            // Known wrong (LH-T05): the salary is capped by the labor insurance maximum.
            'high salary' => [200000, 0, 45800, 473.572, 2602.27814],
        ];
    }

    #[DataProvider('cases')]
    public function testCalculate(
        int $salary,
        int $dependents,
        int $insured,
        float $employee,
        float $employer
    ): void {
        $result = (new HealthInsurance(self::CONFIG))->calculate($salary, $dependents, '2025');

        $this->assertIsArray($result);

        $this->assertSame($insured, $result['insured_salary']);
        $this->assertEqualsWithDelta($employee, $result['employee_fee'], 0.001);
        $this->assertEqualsWithDelta($employer, $result['employer_fee'], 0.001);
    }

    /**
     * Known wrong (LH-T03): a year without settings only raises warnings and charges nothing.
     */
    public function testUnknownYearChargesNothingInsteadOfFailing(): void
    {
        set_error_handler(static fn (): bool => true, E_WARNING);

        try {
            $result = (new HealthInsurance(self::CONFIG))->calculate(30000, 2, '2099');
        } finally {
            restore_error_handler();
        }

        $this->assertIsArray($result);

        $this->assertNull($result['insured_salary']);
        $this->assertEqualsWithDelta(0, $result['employee_fee'], 0.001);
        $this->assertEqualsWithDelta(0, $result['employer_fee'], 0.001);
    }
}
