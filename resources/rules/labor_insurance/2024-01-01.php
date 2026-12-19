<?php

// Labor insurance (ordinary accident) and employment insurance, effective 2024-01-01 (ROC 113).
// Rates are [numerator, denominator]. The ordinary accident rate is the full rate minus the
// 1% employment insurance rate; it applies whether or not the insured is covered by employment insurance.
return [
    'item' => 'labor_insurance',
    'effective_from' => '2024-01-01',
    'effective_to' => '2024-12-31',
    'sources' => [
        [
            'title' => '113年 勞工保險普通事故保險費及就業保險保險費合計之被保險人與投保單位分擔金額表',
            'url' => 'https://www.bli.gov.tw/Files/23971',
            'sha256' => 'dfb1cc6da7af7436118c359967e49325513263c20681e7c3dc86d36d0587bd9c',
        ],
        [
            'title' => '113年 勞工保險普通事故保險費被保險人與投保單位分擔金額表（不參加就業保險）',
            'url' => 'https://www.bli.gov.tw/Files/23977',
            'sha256' => '23e001f0dcdefc6ed7ce24703951a8c6c99f59eb619b4afaaa2ebf9833cc0535',
        ],
    ],
    'values' => [
        'ordinary_rate' => [11, 100],
        'employment_rate' => [1, 100],
        'employee_share' => [20, 100],
        'employer_share' => [70, 100],
        'standard_grades' => [27470, 27600, 28800, 30300, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800],
        'all_grades' => [
            11100, 12540, 13500, 15840, 16500, 17280, 17880, 19047, 20008, 21009, 22000, 23100, 24000, 25250,
            26400, 27470, 27600, 28800, 30300, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800,
        ],
    ],
];
