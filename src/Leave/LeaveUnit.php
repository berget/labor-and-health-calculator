<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Leave;

/**
 * The unit a statute counts a leave in. Weeks are not converted to days because the law states them as weeks.
 */
enum LeaveUnit: string
{
    case Day = 'day';
    case Week = 'week';
}
