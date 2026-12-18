<?php

// Labor insurance (ordinary accident) and employment insurance, effective 2026-01-01 (ROC 115).
// Rates are [numerator, denominator]. The ordinary accident rate is the full rate (12.5%) minus the
// 1% reduction that applies whether or not the insured is covered by employment insurance.
return [
    'item' => 'labor_insurance',
    'effective_from' => '2026-01-01',
    'effective_to' => '2026-12-31',
    'sources' => [
        [
            'title' => '115年 勞工保險普通事故保險費及就業保險保險費合計之被保險人與投保單位分擔金額表',
            'url' => 'https://www.bli.gov.tw/Files/25696',
            'sha256' => 'c1990e936b3e8028b7d3572f25f7f77afb4677ccc195c4492e2222ad01d140ea',
        ],
        [
            'title' => '115年 勞工保險普通事故保險費被保險人與投保單位分擔金額表（不參加就業保險）',
            'url' => 'https://www.bli.gov.tw/Files/25693',
            'sha256' => 'be7ba9447be6cb6e034904a353f3b280fd81ff4d28116eda0a92b24608595abe',
        ],
    ],
    'values' => [
        'ordinary_rate' => [23, 200],
        'employment_rate' => [1, 100],
        'employee_share' => [20, 100],
        'employer_share' => [70, 100],
        'standard_grades' => [29500, 30300, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800],
        'all_grades' => [
            11100, 12540, 13500, 15840, 16500, 17280, 17880, 19047, 20008, 21009, 22000, 23100, 24000, 25250,
            26400, 27600, 28590, 29500, 30300, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800,
        ],
    ],
];
