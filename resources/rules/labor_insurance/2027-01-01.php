<?php

// Labor insurance (ordinary accident) and employment insurance, effective 2027-01-01 (ROC 116).
// Rates are [numerator, denominator]. The ordinary accident rate is the full rate (13%) minus the
// 1% reduction, which the official tables for insured persons with and without employment insurance both use.
return [
    'item' => 'labor_insurance',
    'effective_from' => '2027-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '116年 勞工保險投保薪資分級表',
            'url' => 'https://www.bli.gov.tw/Files/26684',
            'sha256' => '9cfd69dea48e49ba8f941b57b0689a68d5c1ab317fc9c8c8f52654cf4da4f347',
        ],
        [
            'title' => '116年 勞工保險普通事故保險費及就業保險保險費合計之被保險人與投保單位分擔金額表',
            'url' => 'https://www.bli.gov.tw/Files/26671',
            'sha256' => '73ce02b26f4666a0c275ba0c16716aa1ee116d2c4dd4c1bce209ddb8cd98e8e1',
        ],
        [
            'title' => '116年 勞工保險普通事故保險費被保險人與投保單位分擔金額表（不參加就業保險）',
            'url' => 'https://www.bli.gov.tw/Files/26668',
            'sha256' => '71924fdbf429ef580656f77fba969b8b0f2a251ccfa727c88732c0e8b91339c7',
        ],
    ],
    'values' => [
        'ordinary_rate' => [12, 100],
        'employment_rate' => [1, 100],
        'employee_share' => [20, 100],
        'employer_share' => [70, 100],
        'standard_grades' => [30900, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800],
        'all_grades' => [
            11100, 12540, 13500, 15840, 16500, 17280, 17880, 19047, 20008, 21009, 22000, 23100, 24000, 25250,
            26400, 27600, 28590, 29500, 30900, 31800, 33300, 34800, 36300, 38200, 40100, 42000, 43900, 45800,
        ],
    ],
];
