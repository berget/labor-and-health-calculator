<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use LaborAndHealthCalculator\Money\Money;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Result\RuleReference;

final class PensionResult
{
    /**
     * @param ServicePeriod|null $service service under the old system, null when there is none
     * @param Ratio $bases bases earned, before any disability increase
     * @param list<RuleReference> $rules
     */
    public function __construct(
        public readonly ?ServicePeriod $service,
        public readonly Ratio $bases,
        public readonly Money $amount,
        public readonly bool $disabilityIncrease,
        public readonly array $rules,
    ) {
    }
}
