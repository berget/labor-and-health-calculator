<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Result\RuleReference;

/**
 * Severance pay split by system. The old and the new part are each rounded and then added.
 */
final class SeveranceResult
{
    /**
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly ?ServicePeriod $oldService,
        public readonly ?ServicePeriod $newService,
        public readonly ?Ratio $oldBase,
        public readonly ?Ratio $newBase,
        public readonly Money $oldAmount,
        public readonly Money $newAmount,
        public readonly Money $total,
        public readonly Ratio $monthlyAverageWage,
        public readonly array $rules,
    ) {
    }
}
