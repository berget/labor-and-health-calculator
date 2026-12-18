<?php

// Average wage (平均工資), effective 2024-01-01 (the start of supported history; the definition has not changed since).
//
// period_months   the look-back period before the event day, which is itself not counted
// floor           for wages paid by days, hours or pieces: at least this share of wages / actual working days
return [
    'item' => 'average_wage',
    'effective_from' => '2024-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞動基準法（第 2 條第 4 款）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030001',
            'sha256' => '9dae95b30016f832229cd5f3710a5f4902257f23b101fa7b8fe0d2f5e9083bed',
        ],
        [
            'title' => '勞動基準法施行細則（第 2 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030002',
            'sha256' => '4b4bc245a23e916013d80bd2d53f5de806dae12ca76de51b103d569f4a309c10',
        ],
    ],
    'values' => [
        'period_months' => 6,
        'floor' => [3, 5],
    ],
];
