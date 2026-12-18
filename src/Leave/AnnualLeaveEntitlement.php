<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Leave;

use DateTimeImmutable;
use LaborAndHealthCalculator\Result\RuleReference;

/**
 * The latest annual leave grant an employee has received as of a date.
 *
 * Each milestone is a separate grant: the 3 days at six months and the 7 days at one year are both received.
 */
final class AnnualLeaveEntitlement
{
    /**
     * @param int $days days of the latest grant, 0 when six months of service are not complete
     * @param int $serviceMonths service in months at that grant (6, 12, 24, ...), 0 when there is none
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly int $days,
        public readonly int $serviceMonths,
        public readonly ?DateTimeImmutable $grantedOn,
        public readonly array $rules,
    ) {
    }
}
