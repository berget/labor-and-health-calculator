<?php

// Occupational accident insurance insured salary grades, effective 2024-01-01 (ROC 113).
// Grades are [insured salary, highest monthly salary in the grade]; the last grade has no ceiling.
// Premium rates depend on the employer's industry and are supplied by the caller, so none are stored here.
return [
    'item' => 'occupational_accident',
    'effective_from' => '2024-01-01',
    'effective_to' => '2024-12-31',
    'sources' => [
        [
            'title' => '113年 勞工職業災害保險投保薪資分級表（112年10月16日勞動部勞動保3字第1120077391號令）',
            'url' => 'https://www.bli.gov.tw/Files/23959',
            'sha256' => 'bdb1be8e1c8aa8dcec2cd205385830a43913369723628a0a945a1789cdfd121c',
        ],
    ],
    'values' => [
        'grades' => [
            [27470, 27470],
            [27600, 27600],
            [28800, 28800],
            [30300, 30300],
            [31800, 31800],
            [33300, 33300],
            [34800, 34800],
            [36300, 36300],
            [38200, 38200],
            [40100, 40100],
            [42000, 42000],
            [43900, 43900],
            [45800, 45800],
            [48200, 48200],
            [50600, 50600],
            [53000, 53000],
            [55400, 55400],
            [57800, 57800],
            [60800, 60800],
            [63800, 63800],
            [66800, 66800],
            [69800, 69800],
            [72800, null],
        ],
    ],
];
