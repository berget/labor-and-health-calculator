<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

use LaborAndHealthCalculator\Result\RuleReference;

final class WorkingHoursReport
{
    /**
     * @param list<WorkingHoursViolation> $violations
     * @param int $overtimeMinutes extended working time counted toward the monthly limit (disaster work excluded)
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly array $violations,
        public readonly int $overtimeMinutes,
        public readonly array $rules,
    ) {
    }

    public function isCompliant(): bool
    {
        return $this->violations === [];
    }
}
