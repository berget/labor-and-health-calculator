# 變更紀錄

格式參考 [Keep a Changelog](https://keepachangelog.com/zh-TW/1.1.0/)，版本號依 [語意化版本](https://semver.org/lang/zh-TW/)。

## [未發布]

### 新增

- `OccupationalAccidentCalculator::calculate()` 新增選用參數 `rounding`，預設仍是四捨五入，既有呼叫不受影響。職災保費的進位方式沒有官方資料可核對，呼叫端可依勞保局實際金額改用其他方式。

## [2.1.0] - 2026-12-20

### 新增

- 勞保（含就保）、健保、勞退提繳與職災保險補上 2024（113 年）、2025（114 年）規則。勞保與健保以 golden 測試逐格比對官方分擔表與負擔金額表，勞退與職災的分級表用 115、116 年既有規則驗證過解析器後取自官方 PDF。查 2024-01-01 以前仍丟 `NoRuleForDate`。

## [2.0.0] - 2026-12-19

2.0.0 以全新的介面重寫計算核心：金額一律用整數與分數，不用浮點數；數值由內建規則依日期提供；每筆結果帶規則版本與官方原文的網址與 SHA-256。1.x 的舊類別仍保留，但已棄用。

### 新增

- 金額與分數：`Money`、`Ratio`、`Rounding`（四捨五入、無條件進位、無條件捨去），溢位時丟例外。
- 規則資料：`resources/rules/<項目>/<生效日>.php`，由 `FileRuleRepository::builtIn()` 讀取；自訂規則可實作 `RuleRepository`。查不到規則的日期丟 `NoRuleForDate`，不回傳 0 或猜測值。
- 保險：`LaborInsuranceCalculator`（勞保普通事故＋就保）、`HealthInsuranceCalculator`、`LaborPensionCalculator`（勞退提繳）、`OccupationalAccidentCalculator`（職災保險）。
- 加班與工時：`OvertimeCalculator`（月薪制加班費）、`WorkingHoursChecker`（單日、單月、三個月延長工時上限）。
- 假別：`AnnualLeaveCalculator`（週年制特別休假與未休工資）、`StatutoryLeaveCalculator`（請假規則與性平法假別日數，含婚假 2026-10-01 起 14 日、性平法新制 2027-01-01 起）。
- 離職：`AverageWageCalculator`、`SeveranceCalculator`（預告期間、預告工資、新舊制資遣費）、`LaborStandardsRetirementCalculator`（舊制退休金）。
- 架構掃描測試：計算類別不得使用浮點數、不得讀系統時間。

### 授權

- 授權由 `proprietary` 改為 MIT，新增 `LICENSE`。

### 棄用

- `LaborInsurance`、`HealthInsurance` 標為 `@deprecated`，預計 3.0.0 移除，不再修正，金額不能用於發薪或申報。問題清單見 README。

### 升級說明

從 1.x 升級：

| 1.x | 2.0.0 |
|---|---|
| `LaborInsurance::calculate($salary, $year)` | `LaborInsuranceCalculator::calculate(new LaborInsuranceInput($salary, $date))` |
| `HealthInsurance::calculate($salary, $dependents, $year)` | `HealthInsuranceCalculator::calculate($salary, $date, $dependents)` |

- 新介面用日期（`DateTimeImmutable`）而不是年份字串，數值由內建規則提供，不再由呼叫端傳入設定。
- 金額回傳 `Money`，用 `amount()` 取整數元；舊介面回傳的小數會變成已進位的整數，結果可能不同，這是修正，不是退步。
- 查不到規則時會丟 `NoRuleForDate`，請在呼叫端處理，舊介面的 0 或 `null` 不會再出現。
- 輸入不合法（例如薪資 0 元、眷屬數為負數）會丟 `InvalidInput`。
- PHP 需求維持 8.2 以上。

### 已知限制

- 保險類規則從 2026-01-01（115 年）起；113、114 年的勞保與健保資料，以及 116 年健保，官方資料尚未納入，查詢會丟 `NoRuleForDate`。
- 職災保費的進位與按日計算沒有官方資料可核對，是比照勞保的假設。
- 加班費、資遣費、退休金的期望值是依勞動部試算系統公開原始碼手算，沒有用官方頁面逐組核對。
- 資遣費起算日為 29 到 31 日時，日數可能與官方差一天。
- 特別休假只支援週年制；性平法新制的施行日採 2027-01-01，正式公告若不同需更新規則檔。
