# 勞保與健保計算套件

一個用於計算台灣各年份勞保與健保費用的 PHP 函式庫。

## 已知計算錯誤

> **目前版本的金額不能直接用於發薪或申報。** 以下問題會在後續版本修正。

| 問題 | 影響 |
|---|---|
| 沒有投保薪資分級表 | 勞保與健保直接用實際薪資計算，例如 30,000 元沒有歸到 30,300 元這一級 |
| 保費沒有進位到元 | 回傳 757.5、2651.25 這類小數 |
| 健保沿用勞保的投保薪資上下限 | 高薪者的健保費明顯低估 |
| 下方範例讓健保套用勞保的負擔比例（20%／70%） | 健保的負擔比例與勞保不同，照範例算出的健保費不正確 |
| 查不到年度設定時不會報錯 | 只出現 PHP warning；健保回傳 0 元；勞保在 PHP 8.2／8.3 回傳 0 元、8.4 回傳 `null` |
| 不檢查輸入 | 薪資 0 元照算最低級；眷屬數為負數時員工健保費是 0 |
| 範例與測試用的是 2025 年數值 | 2026 年起投保薪資下限等數值不同，使用前要自行換成當年度數值 |

健保的分級表、負擔比例與眷口數尚未以健保署原文核對。

## 安裝方式

執行 `composer install` 安裝相關依賴套件。

## 使用方式

```php
require 'vendor/autoload.php';

use LaborAndHealthCalculator\LaborInsurance;
use LaborAndHealthCalculator\HealthInsurance;

$config = [
    '2025' => [
        'min_insured_salary' => 28590,
        'max_insured_salary' => 45800,
        'labor_insurance_rate' => 0.125,
        'employee_ratio' => 0.2,
        'employer_ratio' => 0.7,
        'employee_limit' => 1145,
        'employer_limit' => 4008,
        'health_insurance_rate' => 0.0517,
        'dependent_limit' => 3,
        'average_dependents' => 1.57,
    ]
];

$laborInsurance = new LaborInsurance($config);
$result = $laborInsurance->calculate(30000, '2025');
print_r($result);

$healthInsurance = new HealthInsurance($config);
$result = $healthInsurance->calculate(30000, 2, '2025');
print_r($result);
```

## 開發

需要 PHP 8.2 以上。

```bash
composer test      # PHPUnit
composer analyse   # PHPStan
```
