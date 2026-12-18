<?php

// Annual leave (特別休假) for full-time employees under the anniversary system, effective 2024-01-01
// (the start of supported history; the table itself has been in force since 2017-01-01).
//
// six_month_days   days granted the day after six months of service
// by_full_years    [from full years of service, days]; the row with the largest "from" not above the years applies
// after_ten_years  beyond ten years, one more day per year of service (per_year), up to max
return [
    'item' => 'annual_leave',
    'effective_from' => '2024-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞動基準法（第 38 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030001',
            'sha256' => '9dae95b30016f832229cd5f3710a5f4902257f23b101fa7b8fe0d2f5e9083bed',
        ],
        [
            'title' => '勞動基準法施行細則（第 5、24、24-1 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030002',
            'sha256' => '4b4bc245a23e916013d80bd2d53f5de806dae12ca76de51b103d569f4a309c10',
        ],
        [
            'title' => '勞動部 勞工離職，特別休假結算要特別注意！（離職一律依到職日結算、畸零月數不另給假）',
            'url' => 'https://www.mol.gov.tw/1607/1632/1640/49539/post',
            'sha256' => '2081a7c89ebdf753d5013af521c4e49490e1d2c599ed17250edd617f91193edc',
        ],
        [
            'title' => '勞動部 離職當年畸零月數是否須依比例計給特別休假（滿 1 年共可取得 3 日與 7 日）',
            'url' => 'https://www.mol.gov.tw/1607/28690/2282/2284/2292/81182/post',
            'sha256' => 'a23bb38e6a0b399f711d8b34771a34c37ea6fd7c887d241abed7369de3fc64d9',
        ],
        [
            'title' => '勞動部 特休未休工資如何計算（月薪制：最近一個月正常工時工資除以 30）',
            'url' => 'https://www.mol.gov.tw/1607/28690/2282/2284/2290/7171/?cprint=pt',
            'sha256' => 'ced2a4b99f6fdea31c8340f78d417d8f2b5371ba8f432af0ec58a67a0de0484d',
        ],
    ],
    'values' => [
        'six_month_days' => 3,
        'by_full_years' => [[1, 7], [2, 10], [3, 14], [5, 15], [10, 16]],
        'after_ten_years' => ['per_year' => 1, 'max' => 30],
        'wage_days_per_month' => 30,
    ],
];
