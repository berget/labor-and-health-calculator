# 勞保、健保、勞退、職災保費計算套件

依日期取用官方規則，計算台灣一般受僱者每月的勞工保險與就業保險、全民健康保險、勞工退休金提繳、職業災害保險。金額全程用整數與分數運算，沒有浮點數；每筆結果都帶規則版本與官方原文的網址和 SHA-256。

## 涵蓋範圍

| 項目 | 類別 | 內建規則年度 | 核對方式 |
|---|---|---|---|
| 勞保普通事故＋就保 | `LaborInsuranceCalculator` | 113 至 116 年 | 與勞保局分擔表逐格一致（含不參加就保） |
| 健保 | `HealthInsuranceCalculator` | 113 至 115 年 | 各年分級表與健保署負擔金額表逐格一致（113 年 50 級、114 年 59 級、115 年 58 級）；116 年官方尚未公告，查詢會丟 `NoRuleForDate` |
| 勞退提繳 | `LaborPensionCalculator` | 115、116 年 | 分級表取自勞保局；進位依施行細則第 22 條；官方範例 36,300 元得 2,178 元 |
| 職災保險 | `OccupationalAccidentCalculator` | 115、116 年 | 分級表取自勞保局；**保費進位與按日計算沒有官方資料可核對**，是比照勞保的假設 |
| 加班費（月薪制） | `OvertimeCalculator` | 2024-01-01 起 | 倍率與進位依勞動部試算系統的公開原始碼；**期望值是手算，沒有用官方頁面逐組核對** |
| 工時上限檢查 | `WorkingHoursChecker` | 2024-01-01 起 | 勞基法第 32、36 條；不檢查每週 40 小時 |
| 特別休假（週年制） | `AnnualLeaveCalculator` | 2024-01-01 起 | 勞基法第 38 條與勞動部函釋；曆年制尚未支援 |
| 平均工資 | `AverageWageCalculator` | 2024-01-01 起 | 勞基法第 2 條與施行細則第 2 條；工資總額與扣除期間由呼叫端提供 |
| 預告期間、預告工資、資遣費（新舊制） | `SeveranceCalculator` | 2024-01-01 起 | 基數與進位對照勞動部資遣費試算系統原始碼；**期望值是手算，沒有用官方頁面逐組核對**；起算日為 29 到 31 日時日數可能與官方差一天 |
| 舊制退休金 | `LaborStandardsRetirementCalculator` | 2024-01-01 起 | 勞基法第 55 條；不檢查是否符合退休條件 |
| 請假規則與性平法假別 | `StatutoryLeaveCalculator` | 2024-01-01 起 | 婚假 2026-10-01 起 14 日；性平法新制依 2027-01-01 施行（行政院尚未正式公告，見下） |

查不到規則的日期（勞保與健保是 2024-01-01 以前，勞退提繳與職災保險是 2026-01-01 以前，加班、工時、假別是 2024-01-01 以前）一律丟 `NoRuleForDate`，不會回傳 0 或猜測值。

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

### 加班費、工時與假別

時薪是月薪除以 240 的分數，各項加班費以分數加總，只在月總額進位一次，進位方式由呼叫端指定或用預設的無條件進位。出勤類別（平日、休息日、休假日、例假日）由呼叫端判斷，套件不內建班表。

```php
use LaborAndHealthCalculator\Leave\LeaveType;
use LaborAndHealthCalculator\Leave\StatutoryLeaveCalculator;
use LaborAndHealthCalculator\Overtime\DayType;
use LaborAndHealthCalculator\Overtime\OvertimeCalculator;
use LaborAndHealthCalculator\Overtime\OvertimeEntry;
use LaborAndHealthCalculator\Rules\FileRuleRepository;

$rules = FileRuleRepository::builtIn();
$overtime = new OvertimeCalculator($rules);
// Monthly pay 36,000 is exactly 150 per hour: a 10 hour weekday earns 2 hours at 4/3, a rest day of 3 hours earns 2 at 4/3 and 1 at 5/3.
$result = $overtime->calculate(36000, new DateTimeImmutable('2026-06-15'), [
    new OvertimeEntry(DayType::Weekday, 600),
    new OvertimeEntry(DayType::RestDay, 180),
]);
echo $result->total->amount(), "\n";
// expect: 1050

$leave = new StatutoryLeaveCalculator($rules);
$marriage = $leave->entitlement(LeaveType::Marriage, new DateTimeImmutable('2026-10-01'));
echo $marriage->amount, ' ', $marriage->unit->value, "\n";
// expect: 14 day
```

工時上限檢查與特別休假（週年制）：

```php
use LaborAndHealthCalculator\Leave\AnnualLeaveCalculator;
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Overtime\DayType;
use LaborAndHealthCalculator\Overtime\OvertimeEntry;
use LaborAndHealthCalculator\Overtime\WorkingHoursChecker;
use LaborAndHealthCalculator\Rules\FileRuleRepository;

$rules = FileRuleRepository::builtIn();

// 22 weekdays of 10 hours (2 hours of overtime each) and one 13 hour day: over the 12 hour daily limit and over 46 overtime hours in the month.
$entries = array_fill(0, 22, new OvertimeEntry(DayType::Weekday, 600));
$entries[] = new OvertimeEntry(DayType::Weekday, 780);
$report = (new WorkingHoursChecker($rules))->check(new DateTimeImmutable('2026-06-30'), $entries);
echo implode(',', array_map(static fn ($v) => $v->code, $report->violations)), "\n";
// expect: daily_limit,monthly_limit

// Hired 2020-03-01, 6 years 9 months on 2026-12-18: 15 days. 1.5 unused days at a monthly wage of 36,000 pay 1,800.
$annual = new AnnualLeaveCalculator($rules);
$entitlement = $annual->entitlement(new DateTimeImmutable('2020-03-01'), new DateTimeImmutable('2026-12-18'));
$pay = $annual->unusedLeavePay(36000, Ratio::of(3, 2), new DateTimeImmutable('2026-12-18'), Rounding::Ceiling);
echo $entitlement->days, ' ', $pay->amount(), "\n";
// expect: 15 1800
```

新制施行日當天仍在請求期間內的權利適用新制（勞動部 Q&A）。`StatutoryLeaveCalculator` 只依你傳入的日期查表，遇到跨新制的案例，請傳入請求期間內、施行日當天或之後的日期；由事由日期自動判斷的功能（LH-T19）要等性別平等工作法施行細則正式公布才做。性別平等工作法新制的施行日採 2027-01-01，法條本文是「由行政院定之」，若正式公告的日期不同，需要更新規則檔。

### 平均工資、資遣費與舊制退休金

平均工資保持為分數，資遣費與退休金在最後一步進位（預設無條件進位，與勞動部試算系統相同；新舊制各自進位後相加）。月平均工資是日平均工資乘 30。

```php
use LaborAndHealthCalculator\Money\Ratio;
use LaborAndHealthCalculator\Money\Rounding;
use LaborAndHealthCalculator\Rules\FileRuleRepository;
use LaborAndHealthCalculator\Severance\AverageWageCalculator;
use LaborAndHealthCalculator\Severance\PensionScheme;
use LaborAndHealthCalculator\Severance\SeveranceCalculator;

$rules = FileRuleRepository::builtIn();
$average = (new AverageWageCalculator($rules))->calculate(new DateTimeImmutable('2026-12-18'), new DateTimeImmutable('2020-03-01'), 183000);
echo $average->days, ' ', $average->perDayRounded(Rounding::Nearest)->amount(), "\n";
// expect: 183 1000

$severance = new SeveranceCalculator($rules);
// Daily average wage 1,200 (36,000 a month), 6 years 9 months 18 days of service.
$old = $severance->severance(new DateTimeImmutable('2020-03-01'), new DateTimeImmutable('2026-12-18'), Ratio::of(1200), PensionScheme::old());
$new = $severance->severance(new DateTimeImmutable('2020-03-01'), new DateTimeImmutable('2026-12-18'), Ratio::of(1200), PensionScheme::new());
echo $old->total->amount(), ' ', $new->total->amount(), "\n";
// expect: 246000 122400
```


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

協作規則見 [CONTRIBUTING.md](CONTRIBUTING.md)。版本變更與升級說明見 [CHANGELOG.md](CHANGELOG.md)。

## 授權

[MIT](LICENSE)。計算結果僅供參考，發薪或申報前請以主管機關公告為準。
