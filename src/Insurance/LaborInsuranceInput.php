<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Insurance;

use DateTimeImmutable;

final class LaborInsuranceInput
{
    public function __construct(
        public readonly int $monthlySalary,
        public readonly DateTimeImmutable $date,
        public readonly int $insuredDays = 30,
        public readonly bool $employmentInsured = true,
    ) {
    }
}
