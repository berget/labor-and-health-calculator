<?php

// Working hours limits, effective 2024-01-01 (the start of supported history).
// Limits are in hours. ordinary_hours is how many hours of a day are not counted as extended working time:
// on a rest day every hour of work is extended time (Enforcement Rules of the Labor Standards Act, article 20-1).
return [
    'item' => 'working_hours',
    'effective_from' => '2024-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞動基準法（第 32、36 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030001',
            'sha256' => '9dae95b30016f832229cd5f3710a5f4902257f23b101fa7b8fe0d2f5e9083bed',
        ],
        [
            'title' => '勞動基準法施行細則（第 20-1 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030002',
            'sha256' => '4b4bc245a23e916013d80bd2d53f5de806dae12ca76de51b103d569f4a309c10',
        ],
    ],
    'values' => [
        'daily_max_hours' => 12,
        'monthly_overtime_max_hours' => 46,
        'monthly_overtime_max_hours_with_consent' => 54,
        'three_month_overtime_max_hours' => 138,
        'ordinary_hours' => [
            'weekday' => 8,
            'rest_day' => 0,
            'holiday' => 8,
            'day_off' => 8,
        ],
    ],
];
