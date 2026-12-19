<?php

// Labor insurance (ordinary accident) and employment insurance, effective 2025-01-01 (ROC 114).
// Rates are [numerator, denominator]. The ordinary accident rate is the full rate minus the
// 1% employment insurance rate; it applies whether or not the insured is covered by employment insurance.
return [
    'item' => 'labor_insurance',
    'effective_from' => '2025-01-01',
    'effective_to' => '2025-12-31',
    'sources' => [
        [
            'title' => '114年 勞工保險普通事故保險費及就業保險保險費合計之被保險人與投保單位分擔金額表',
            'url' => 'https://www.bli.gov.tw/Files/24806',
            'sha256' => '1bf65e9a7e322325ccaa41f5ea67b6d4576aa8dfaaa666abc5fd10712cbca316',
        ],
        [
            'title' => '114年 勞工保險普通事故保險費被保險人與投保單位分擔金額表（不參加就業保險）',
            'url' => 'https://www.bli.gov.tw/Files/24812',
            'sha256' => '915e25d38ca0bed1e855e91b5fd73fd4fa1bd31a3de47b507834cae5ef567c0f',
        ],
    ],
    'values' => [
        'ordinary_rate' => [23, 200],
        'employment_rate' => [1, 100],
        'employee_share' => [20, 100],
        'employer_share' => [70, 100],
        'standard_grades' => [28590, 28800, 30300, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800],
        'all_grades' => [
            11100, 12540, 13500, 15840, 16500, 17280, 17880, 19047, 20008, 21009, 22000, 23100, 24000, 25250,
            26400, 27600, 28590, 28800, 30300, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800,
        ],
    ],
];
