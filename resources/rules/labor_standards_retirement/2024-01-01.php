<?php

// Retirement pay under the Labor Standards Act (the old system), article 55, effective 2024-01-01.
//
// Years of service are rounded in half years: a remainder of at least half_year_months months counts as a full
// year, a smaller remainder that is not zero counts as half a year.
// bases_first_years  years that earn bases_per_year_first bases each; later years earn bases_per_year_after
// disability_increase  extra share when the worker is forced to retire because of a duty-related disability
return [
    'item' => 'labor_standards_retirement',
    'effective_from' => '2024-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞動基準法（第 55、84-2 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030001',
            'sha256' => '9dae95b30016f832229cd5f3710a5f4902257f23b101fa7b8fe0d2f5e9083bed',
        ],
        [
            'title' => '勞動部 勞基法退休金試算系統（年資零頭與基數的算法，原始碼）',
            'url' => 'https://calcr2.mol.gov.tw/js/zhHantTW/labor_retire.js',
            'sha256' => '9d08a7f94599d48f4d06c555601b2718d4867aabf98f10193209292474aa1c24',
        ],
    ],
    'values' => [
        'days_per_month' => 30,
        'half_year_months' => 6,
        'bases_first_years' => 15,
        'bases_per_year_first' => 2,
        'bases_per_year_after' => 1,
        'max_bases' => 45,
        'disability_increase' => [1, 5],
    ],
];
