<?php

// Notice period and severance pay, effective 2024-01-01 (the start of supported history; these rules have not
// changed in that time).
//
// notice_tiers        [from whole months of service, days of notice]; the largest "from" not above the service applies
// days_per_month      a month's average wage is the daily average wage times this
// old_system          Labor Standards Act article 17: one month per year, any leftover day counts as a month
// new_system          Labor Pension Act article 12: half a month per year, prorated by 30 day months, up to cap bases
return [
    'item' => 'severance',
    'effective_from' => '2024-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞動基準法（第 16、17、84-2 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030001',
            'sha256' => '9dae95b30016f832229cd5f3710a5f4902257f23b101fa7b8fe0d2f5e9083bed',
        ],
        [
            'title' => '勞工退休金條例（第 11、12 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030020',
            'sha256' => '716f0cc062795554c7c26ea55f9f810c963cd2d272cd6660781c2881fdcc1624',
        ],
        [
            'title' => '勞動部 預告期間及預告工資之計算（109-10-29 令釋）',
            'url' => 'https://www.mol.gov.tw/1607/28162/28296/28340/28342/28348/47070/post',
            'sha256' => '8206b47ab3d48594e735d0b77feeffab69051979fdc04882055e04659e392688',
        ],
        [
            'title' => '勞動部 資遣費試算系統（舊制與新制基數的算法，原始碼）',
            'url' => 'https://calcr2.mol.gov.tw/js/zhHantTW/severance_pay.js',
            'sha256' => '698409907c9c27bdd29e44c684c851785ecb79dd448261497b91414060127186',
        ],
    ],
    'values' => [
        'notice_tiers' => [[3, 10], [12, 20], [36, 30]],
        'days_per_month' => 30,
        'old_system' => ['months_per_year' => 12],
        'new_system' => ['year_days' => 360, 'month_days' => 30, 'denominator' => 720, 'cap' => 6],
    ],
];
