<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

/**
 * One limit that was exceeded. Codes: daily_limit, monthly_limit, three_month_limit.
 */
final class WorkingHoursViolation
{
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly int $actualMinutes,
        public readonly int $limitMinutes,
    ) {
    }
}
