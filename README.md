# 勞保、健保、勞退、職災保費計算套件

依日期取用官方規則，計算台灣一般受僱者每月的勞工保險與就業保險、全民健康保險、勞工退休金提繳、職業災害保險。金額全程用整數與分數運算，沒有浮點數；每筆結果都帶規則版本與官方原文的網址和 SHA-256。

## 涵蓋範圍

| 項目 | 類別 | 內建規則年度 | 核對方式 |
|---|---|---|---|
| 勞保普通事故＋就保 | `LaborInsuranceCalculator` | 115、116 年 | 與勞保局分擔表逐格一致（含不參加就保） |
| 健保 | `HealthInsuranceCalculator` | 115 年 | 58 級與健保署負擔金額表逐格一致；116 年官方尚未公告，查詢會丟 `NoRuleForDate` |
| 勞退提繳 | `LaborPensionCalculator` | 115、116 年 | 分級表取自勞保局；進位依施行細則第 22 條；官方範例 36,300 元得 2,178 元 |
| 職災保險 | `OccupationalAccidentCalculator` | 115、116 年 | 分級表取自勞保局；**保費進位與按日計算沒有官方資料可核對**，是比照勞保的假設 |

查不到規則的日期（目前是 2026-01-01 以前）一律丟 `NoRuleForDate`，不會回傳 0 或猜測值。

## 安裝與使用

```bash
composer install
```

需要 PHP 8.2 以上。

### 勞保與就保

```php
use LaborAndHealthCalculator\Insurance\LaborInsuranceCalculator;
use LaborAndHealthCalculator\Insurance\LaborInsuranceInput;
use LaborAndHealthCalculator\Rules\FileRuleRepository;

$calculator = new LaborInsuranceCalculator(FileRuleRepository::builtIn());
$result = $calculator->calculate(new LaborInsuranceInput(30000, new DateTimeImmutable('2027-01-15')));

echo $result->insuredSalary->amount(), ' ', $result->employee->amount(), ' ', $result->employer->amount(), "\n";
// expect: 30900 804 2812
foreach ($result->lines as $line) {
    echo $line->label, ' ', $line->amount->amount(), "\n";
}
// expect: 普通事故保險費（本人） 742
// expect: 普通事故保險費（單位） 2596
// expect: 就業保險費（本人） 62
// expect: 就業保險費（單位） 216
echo $result->rules[0]->effectiveFrom, ' ', $result->rules[0]->sources[0]->url, "\n";
// expect: 2027-01-01 https://www.bli.gov.tw/Files/26684
```

`LaborInsuranceInput` 還可以指定投保日數（到職、離職當月，1 到 30）以及是否參加就保。部分工時、職訓等低於一般級距的身分，用 `calculateForInsuredSalary()` 直接指定投保薪資。

### 健保

```php
use LaborAndHealthCalculator\Insurance\HealthInsuranceCalculator;
use LaborAndHealthCalculator\Rules\FileRuleRepository;

$calculator = new HealthInsuranceCalculator(FileRuleRepository::builtIn());
$result = $calculator->calculate(30000, new DateTimeImmutable('2026-06-15'), dependents: 2);

echo $result->insuredAmount->amount(), ' ', $result->employee->amount(), ' ', $result->employer->amount(), ' ', $result->government->amount(), "\n";
// expect: 30300 1410 1466 244
```

`employee` 是本人加眷屬的合計，眷屬超過 3 人以 3 人計。

### 勞退提繳與職災

```php
use LaborAndHealthCalculator\Insurance\LaborPensionCalculator;
use LaborAndHealthCalculator\Insurance\OccupationalAccidentCalculator;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Rules\FileRuleRepository;

$rules = FileRuleRepository::builtIn();
$date = new DateTimeImmutable('2027-01-15');

$pension = (new LaborPensionCalculator($rules))->calculate(36300, $date);
echo $pension->contributionWage->amount(), ' ', $pension->employer->amount(), "\n";
// expect: 36300 2178

// Premium rates depend on the employer's industry, so the caller supplies them: 0.21% and 0.05% here.
$accident = (new OccupationalAccidentCalculator($rules))->calculate(30000, $date, Ratio::of(21, 10000), Ratio::of(5, 10000));
echo $accident->insuredSalary->amount(), ' ', $accident->employer->amount(), "\n";
// expect: 30900 80
```

勞退提繳率以千分率整數傳入（60 代表 6.0%），雇主低於 6% 一律以 6% 計。勞退月提繳工資不得低於勞保投保薪資的規定，套件不檢查，請傳入已符合規定的金額。

## 規則資料

規則放在 `resources/rules/<項目>/<生效日>.php`，每份附官方原文網址與 SHA-256。同一項目的生效期間不得重疊，測試會檢查。要用自己的規則，實作 `RuleRepository` 介面後傳給計算類別即可。

## 舊類別已棄用

`LaborInsurance`、`HealthInsurance` 是 1.x 的舊介面，標為 `@deprecated`，預計 3.0.0 移除，不再修正。它們的金額**不能用於發薪或申報**：

| 問題 | 影響 |
|---|---|
| 沒有投保薪資分級表 | 勞保與健保直接用實際薪資計算，例如 30,000 元沒有歸到 30,300 元這一級 |
| 保費沒有進位到元 | 回傳 757.5、2651.25 這類小數 |
| 健保沿用勞保的投保薪資上下限 | 高薪者的健保費明顯低估 |
| 查不到年度設定時不會報錯 | 只出現 PHP warning；健保回傳 0 元；勞保在 PHP 8.2、8.3 回傳 0 元、8.4 回傳 `null` |
| 不檢查輸入 | 薪資 0 元照算最低級；眷屬數為負數時員工健保費是 0 |

升級對照：`LaborInsurance::calculate($salary, $year)` 換成 `LaborInsuranceCalculator::calculate(new LaborInsuranceInput($salary, $date))`；`HealthInsurance::calculate($salary, $dependents, $year)` 換成 `HealthInsuranceCalculator::calculate($salary, $date, $dependents)`。新介面用日期而不是年份字串，數值由內建規則提供，不再由呼叫端傳入設定。

## 開發

```bash
composer test      # PHPUnit
composer analyse   # PHPStan
```

協作規則見 [CONTRIBUTING.md](CONTRIBUTING.md)。
