<?php

// Statutory leave amounts. Gender Equality in Employment Act amendments from 2027-01-01 (announced; confirm the date set by the Executive Yuan).
// pay is [numerator, denominator] of the wage, or null when the pay depends on other rules and is not encoded.
return [
    'item' => 'statutory_leave',
    'effective_from' => '2027-01-01',
    'effective_to' => null,
    'sources' => [
        [
            'title' => '勞工請假規則（第 2、3、4、7 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030006',
            'sha256' => 'd2c5a5ec6574be516759992cc6df8fd0fb4399bb221750c0593c343fc9597b0e',
        ],
        [
            'title' => '性別平等工作法（第 14、15、16-1 條）',
            'url' => 'https://law.moj.gov.tw/LawClass/LawAll.aspx?pcode=N0030014',
            'sha256' => '4b6e0f8fef586226c42bce273282883e56537c4be923b625f56f237e5b135345',
        ],
        [
            'title' => '勞動部 婚假新制 Q&A（8 日增為 14 日，115-10-01 施行）',
            'url' => 'https://www.mol.gov.tw/1607/28162/28166/90735/99106/post',
            'sha256' => 'a94c679b4cfd1b8cda78a7f3e7e2dff94079a43665ea8d50967cfc2406f10e05',
        ],
        [
            'title' => '勞動部 性別平等工作法部分條文修正新制 Q&A（舊制 8 週與 7 日，新制 14 週與 14 日，116-01-01）',
            'url' => 'https://www.mol.gov.tw/1607/28162/28166/90735/100097/post',
            'sha256' => 'db062823375ee8862005c6b2c20e583c8a179f84fb9e26895b68c5c3d487be93',
        ],
        [
            'title' => '行政院第 4030 次會議 勞動部簡報（三讀後新制內容，116-01-01 上路）',
            'url' => 'https://www.mol.gov.tw/media/4lgnuryl/%E6%80%A7%E5%88%A5%E5%B9%B3%E7%AD%89%E5%B7%A5%E4%BD%9C%E6%B3%95%E5%8F%8A%E5%B0%B1%E6%A5%AD%E4%BF%9D%E9%9A%AA%E6%B3%95%E4%B8%89%E8%AE%80%E5%BE%8C%E6%96%B0%E5%88%B6%E5%85%A7%E5%AE%B9.pdf?mediaDL=true',
            'sha256' => '7524527911ea2b7ae6eb007cd0b65644891921e2a8f67d113b5ced86a1081a91',
        ],
    ],
    'values' => [
        'leaves' => [
            'marriage' => ['amount' => 14, 'unit' => 'day', 'pay' => [1, 1]],
            'bereavement_parent_or_spouse' => ['amount' => 8, 'unit' => 'day', 'pay' => [1, 1]],
            'bereavement_grandparent_or_child' => ['amount' => 6, 'unit' => 'day', 'pay' => [1, 1]],
            'bereavement_sibling' => ['amount' => 3, 'unit' => 'day', 'pay' => [1, 1]],
            'sick_leave' => ['amount' => 30, 'unit' => 'day', 'pay' => [1, 2]],
            'personal_leave' => ['amount' => 14, 'unit' => 'day', 'pay' => [0, 1]],
            'maternity' => ['amount' => 14, 'unit' => 'week', 'pay' => null],
            'miscarriage_three_months_or_more' => ['amount' => 4, 'unit' => 'week', 'pay' => null],
            'miscarriage_two_to_three_months' => ['amount' => 2, 'unit' => 'week', 'pay' => null],
            'miscarriage_under_two_months' => ['amount' => 10, 'unit' => 'day', 'pay' => null],
            'prenatal_checkup' => ['amount' => 7, 'unit' => 'day', 'pay' => [1, 1]],
            'paternity' => ['amount' => 14, 'unit' => 'day', 'pay' => [1, 1]],
            'child_care' => ['amount' => 60, 'unit' => 'day', 'pay' => null],
        ],
    ],
];
