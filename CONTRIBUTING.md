# 協作規則

## 分支
- 基準分支：`main`
- 不直接 commit 到基準分支，一律開分支再合併
- 分支命名：`<前綴>/<ID>-<slug>`，前綴用 feat、fix、hotfix、refactor、perf、docs、chore
- ID 由專案負責人發，開工前先確認
- hotfix 從 `main` 開，合併回 `main`

## Commit
```
<type>(<scope>): <正體中文摘要>

<為什麼改>

Refs: <ID>
```

- 分階段 commit，每個 commit 最好都能單獨通過測試
- 不加 Co-Authored-By
- 程式碼註解使用英文

## 規格與紀錄
- 規格、AC、執行紀錄、佐證由專案負責人另外管理，不放進 repo
- repo 裡只寫 ID，commit 訊息就是 repo 端的紀錄

## 合併
- PR 標題：`[<ID>] <標題>`，指派專案負責人 review
- 用 merge commit 合併，不用 squash
- 合併前，專案負責人確認完成檢查都通過

## 測試指令
- `composer test`
- `composer analyse`
