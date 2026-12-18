<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Leave;

use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Result\RuleReference;

final class StatutoryLeaveEntitlement
{
    /**
     * @param Ratio|null $payRatio share of the wage that is paid (1 full, 1/2 half, 0 unpaid); null when it depends on other rules
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly LeaveType $type,
        public readonly int $amount,
        public readonly LeaveUnit $unit,
        public readonly ?Ratio $payRatio,
        public readonly array $rules,
    ) {
    }
}
