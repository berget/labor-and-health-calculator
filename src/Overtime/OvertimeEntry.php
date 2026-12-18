<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

use LaborAndHealthCalculator\Exception\InvalidInput;

/**
 * One day of work: the day type and the total time worked that day, in minutes.
 */
final class OvertimeEntry
{
    public function __construct(
        public readonly DayType $dayType,
        public readonly int $minutesWorked,
        public readonly bool $disaster = false,
    ) {
        if ($minutesWorked < 0 || $minutesWorked > 1440) {
            throw new InvalidInput('Minutes worked in a day must be between 0 and 1440');
        }
    }
}
