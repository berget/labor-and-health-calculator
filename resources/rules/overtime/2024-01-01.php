<?php

// Overtime pay multipliers for monthly-paid employees, effective 2024-01-01 (the start of supported history).
// Hourly wage = monthly pay / monthly_hours (the Ministry of Labor treats a monthly salary as 240 hours unless
// the parties agreed otherwise). Multipliers are [numerator, denominator] of one hour's wage.
//
// Per day type:
//   free_hours  hours that are ordinary working time and earn nothing extra
//   flat_hours  hours of wage added once when the employee worked at all that day (paid at x1)
//   tiers       [hours in the tier or null for no limit, multiplier], applied to hours after free_hours
//   disaster_tiers  the tiers used instead when the work was extended because of a disaster or emergency
return [
    'item' => 'overtime',
    'effective_from' => '2024-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞動基準法（第 24、32、36、39、40 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030001',
            'sha256' => '9dae95b30016f832229cd5f3710a5f4902257f23b101fa7b8fe0d2f5e9083bed',
        ],
        [
            'title' => '勞動部 月薪制加班費計算問答（月薪視為 240 小時）',
            'url' => 'https://www.mol.gov.tw/1607/28690/2282/2284/2290/7119/post',
            'sha256' => '2844143f1b887854945bf73e667e857b5bdc5ad0bf6c463428138b8f88682173',
        ],
        [
            'title' => '勞動部 延時工資（加班費）相關函釋',
            'url' => 'https://www.mol.gov.tw/1607/28162/28166/28180/28198/28200/29052/post',
            'sha256' => 'e1365bf2cf25a4f276096e89c86aaefabc3c89942a4eae03e2cb1499b840f85b',
        ],
        [
            'title' => '勞動部 月薪制加班費試算系統（分段倍率與全月加總後無條件進位的邏輯，原始碼）',
            'url' => 'https://calcr2.mol.gov.tw/js/zhHantTW/monthly.js',
            'sha256' => 'd33013915b3a8b7e8a558b5e0a302273b9177b1ef790e2b65a30b195f44aba85',
        ],
    ],
    'values' => [
        'monthly_hours' => 240,
        'day_types' => [
            'weekday' => [
                'free_hours' => 8,
                'flat_hours' => 0,
                'tiers' => [[2, [4, 3]], [null, [5, 3]]],
                'disaster_tiers' => [[null, [2, 1]]],
            ],
            'rest_day' => [
                'free_hours' => 0,
                'flat_hours' => 0,
                'tiers' => [[2, [4, 3]], [6, [5, 3]], [null, [8, 3]]],
                'disaster_tiers' => [[2, [4, 3]], [6, [5, 3]], [null, [8, 3]]],
            ],
            'holiday' => [
                'free_hours' => 8,
                'flat_hours' => 8,
                'tiers' => [[2, [4, 3]], [null, [5, 3]]],
                'disaster_tiers' => [[null, [2, 1]]],
            ],
            'day_off' => [
                'free_hours' => 8,
                'flat_hours' => 8,
                'tiers' => [[2, [4, 3]], [null, [5, 3]]],
                'disaster_tiers' => [[null, [2, 1]]],
            ],
        ],
    ],
];
