<?php

use LaborAndHealthCalculator\LaborInsurance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Characterization tests: they pin down what the code does today, not what is correct.
 * "Known wrong" notes name the task that is expected to change the behaviour.
 */
class LaborInsuranceTest extends TestCase
{
    private const CONFIG = [
        '2025' => [
            'min_insured_salary' => 28590,
            'max_insured_salary' => 45800,
            'labor_insurance_rate' => 0.125,
            'employee_ratio' => 0.2,
            'employer_ratio' => 0.7,
            'employee_limit' => 1145,
            'employer_limit' => 4008,
        ],
    ];

    /**
     * Known wrong (LH-T04): premiums are not rounded to whole NTD.
     * Known wrong (LH-T04): there is no insured salary grade table, so 30000 is used as is.
     *
     * @return array<string, array{int, int, float, float}>
     */
    public static function salaries(): array
    {
        return [
            // Known wrong (LH-T04): zero salary is accepted instead of rejected.
            'zero' => [0, 28590, 714.75, 2501.625],
            'below minimum' => [20000, 28590, 714.75, 2501.625],
            'between grades' => [30000, 30000, 750.0, 2625.0],
            'on a grade' => [30300, 30300, 757.5, 2651.25],
            'at maximum' => [45800, 45800, 1145.0, 4007.5],
            'above maximum' => [200000, 45800, 1145.0, 4007.5],
        ];
    }

    #[DataProvider('salaries')]
    public function testCalculate(int $salary, int $insured, float $employee, float $employer): void
    {
        $result = (new LaborInsurance(self::CONFIG))->calculate($salary, '2025');

        $this->assertSame($insured, $result['insured_salary']);
        $this->assertEqualsWithDelta($employee, $result['employee_fee'], 0.001);
        $this->assertEqualsWithDelta($employer, $result['employer_fee'], 0.001);
    }

    public function testFeesAreCappedByConfiguredLimits(): void
    {
        $config = self::CONFIG;
        $config['2025']['employee_limit'] = 100;
        $config['2025']['employer_limit'] = 200;

        $result = (new LaborInsurance($config))->calculate(30300, '2025');

        $this->assertSame(100, $result['employee_fee']);
        $this->assertSame(200, $result['employer_fee']);
    }

    /**
     * Known wrong (LH-T03): a year without settings only raises warnings.
     * The result also depends on the PHP version: min(0, null) yields 0 before 8.4
     * (nothing is charged) and null from 8.4 on.
     */
    public function testUnknownYearOnlyWarnsInsteadOfFailing(): void
    {
        set_error_handler(static fn (): bool => true, E_WARNING);

        try {
            $result = (new LaborInsurance(self::CONFIG))->calculate(30000, '2099');
        } finally {
            restore_error_handler();
        }

        $fee = PHP_VERSION_ID >= 80400 ? null : 0;

        $this->assertSame(
            ['insured_salary' => null, 'employee_fee' => $fee, 'employer_fee' => $fee],
            $result
        );
    }
}
