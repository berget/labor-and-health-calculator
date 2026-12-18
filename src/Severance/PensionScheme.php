<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Severance;

use DateTimeImmutable;

/**
 * Which retirement system the service falls under: the Labor Standards Act (old), the Labor Pension Act (new),
 * or old up to the day the worker chose the new system and new after it.
 */
final class PensionScheme
{
    private function __construct(
        private readonly bool $hasOld,
        private readonly bool $hasNew,
        private readonly ?DateTimeImmutable $newFrom,
    ) {
    }

    public static function old(): self
    {
        return new self(true, false, null);
    }

    public static function new(): self
    {
        return new self(false, true, null);
    }

    /**
     * @param DateTimeImmutable $newFrom the first day under the new system
     */
    public static function mixed(DateTimeImmutable $newFrom): self
    {
        return new self(true, true, $newFrom);
    }

    /**
     * Splits the service into its old and new parts. A part that does not exist is null.
     *
     * @return array{0: ServicePeriod|null, 1: ServicePeriod|null}
     */
    public function split(DateTimeImmutable $hireDate, DateTimeImmutable $endExclusive): array
    {
        if (!$this->hasNew) {
            return [ServicePeriod::between($hireDate, $endExclusive), null];
        }
        if (!$this->hasOld || $this->newFrom === null || $this->newFrom <= $hireDate) {
            return [null, ServicePeriod::between($hireDate, $endExclusive)];
        }
        if ($this->newFrom >= $endExclusive) {
            return [ServicePeriod::between($hireDate, $endExclusive), null];
        }

        return [
            ServicePeriod::between($hireDate, $this->newFrom),
            ServicePeriod::between($this->newFrom, $endExclusive),
        ];
    }
}
