<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Overtime;

/**
 * What kind of day the work happened on. The caller decides: schedules differ between companies.
 */
enum DayType: string
{
    /** An ordinary working day (平日). */
    case Weekday = 'weekday';

    /** The rest day of the week (休息日, article 36). */
    case RestDay = 'rest_day';

    /** A national holiday or a day of paid leave worked (休假日, articles 37 and 38). */
    case Holiday = 'holiday';

    /** The statutory day off (例假日); working it is lawful only in a disaster (article 40). */
    case DayOff = 'day_off';

    public function label(): string
    {
        return match ($this) {
            self::Weekday => '平日',
            self::RestDay => '休息日',
            self::Holiday => '休假日',
            self::DayOff => '例假日',
        };
    }
}
