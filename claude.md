# 訂餐系統 (Order System) — CLAUDE.md

Laravel 13 訂餐系統：管理員每天開放餐廳，用戶用預先儲值的錢包訂餐。
舊的逐次實作紀錄在 `docs/history.md`（封存，可能與現況不同）。

---

## 技術堆疊

| 項目 | 版本 |
|------|------|
| PHP | 8.5.4 |
| Laravel | 13.46.0 |
| Laravel Fortify | 1.45.0 |
| Livewire | 4.4.12 |
| Flux UI | 2.22.0 |
| MariaDB | 11.8.6 |
| Nginx | 1.28.3 |
| Node.js | 22.22.2 |
| npm | 10.9.7 |
| Composer | 2.9.8 |
| Tailwind CSS | 4.3.5 |
| @tailwindcss/forms | 0.5.11 |
| Vite（vite-plus） | 8.3 |

**已安裝 PHP 擴充套件：** bcmath, curl, gd, intl, mbstring, redis, xml, zip

**專案路徑：** `/var/www/order-system`

**Docker：** 部署方式見 `docker/README.md`（nginx + PHP 8.5-FPM + MariaDB 11.8）

**專案骨架：** Laravel Livewire Starter Kit（2026-12，取代原本的 Laravel Breeze）

---

## 名詞

| 畫面用詞 | 程式 | 說明 |
|------|------|------|
| 訂單 | `DailySchedule`（路由名稱 `admin.schedules.*`） | 一間餐廳在某天的一次訂餐。編號 `number` ＝建立日期-當天第幾張（`20261223-01`），不重複使用 |
| 點餐／我的訂單 | `Order`、`OrderItem` | 某位用戶在某張訂單點的內容 |

給人看的文字不要再用「排程」。

---

## 角色

- **一般用戶（user）**：訂餐、截止前修改或取消自己的點餐、看自己的訂單與錢包
- **管理員（admin）**：另有餐廳與菜單、訂單管理（含列印）、代訂、儲值、餘額明細、數據統計、用戶管理、登入例外、操作紀錄。也能以自己的身分訂餐
- 停用的帳號（`is_active = false`）立即登出且不能登入

---

## 主要路由

```
/menu、/menu/{schedule}          查看訂餐、點餐頁
/orders、/wallet                 我的訂單、我的錢包
/admin/dashboard                 後台首頁（今天的訂單）
/admin/orders、/admin/orders/{編號}[/print]   訂單管理、單張訂單、列印單
/admin/member-orders/{order}[/paid]          取消某人的點餐、標記已收款
/admin/restaurants、/admin/users、/admin/wallet
/admin/balances[/print]          餘額明細
/admin/stats[/export]            數據統計、匯出 CSV
/admin/sso-exceptions            登入例外（審核使用申請）
/access-request                  申請使用（未登入）
/admin/activity-logs             操作紀錄
```

---

## 重要規則

### 錢包
- 餘額變動一律經過 `App\Support\Wallet::adjust()`（訂單相關用 `DailySchedule::adjustWallet()`），必須在 `DB::transaction()` 裡；餘額不足丟 `InsufficientBalanceException`
- 交易類型：`topup` 儲值、`deduction` 訂餐扣款（含改單補扣）、`refund` 退款（含改單退回）、`adjustment` **只有**管理員手動調整
- 餘額明細（`App\Support\BalanceReport`）：儲值（topup＋adjustment）－消費（deduction－refund）＝餘額
- 金額計算用 `bcmath`

### 訂單
- 能不能點餐看 `DailySchedule::isOrderable()`：餐廳啟用中、已開放、未截止。截止最晚到用餐日當天結束（`orderDeadlineAt()`），用餐日過了一律不能訂
- `order_items` 的品名、單價、甜度冰塊、加料都是下單當時的快照，菜單改價不影響舊訂單
- 下單、改單、代訂共用 `App\Support\OrderLineBuilder`；甜度冰塊選項在 `config/ordering.php`
- **每人每張訂單只有一筆未取消的點餐**：寫入一律經過 `App\Support\OrderWriter`（鎖用戶後檢查）；已點過的人再進點餐頁（`menu.show`）就是修改，代訂也是改同一筆。管理員代訂的本人不能改
- 取消用 `Order::cancelAndRefund()`，不刪除資料；餐廳與訂單都是軟刪除
- **另外支付**（`pay_separately`）：完全不動錢包。收款記在 `orders.paid_amount`（實收金額，空白＝未收），差額用 `Order::amountDue()`

### 登入
- 所有登入方式都要先經過 `App\Actions\Auth\EnsureUserCanLogIn`；登入後導向 `User::homeUrl()`
- 密碼規則：`App\Rules\StrongPassword`
- 沒有寄信服務（`MAIL_MAILER=log`），忘記密碼由管理員在用戶管理重設；開放寄信後在 `config/fortify.php` 恢復 `Features::resetPasswords()`

### 學校單一登入（SSO）

- 流程與 cyut-shorturl 相同：`/auth/cyut` → `auth2.cyut.edu.tw/cyApp/{CYUT_APP_NAME}` → `/auth/callback?token=…`
- `.env` 的 `CYUT_APP_NAME`、`CYUT_SSO_GUID` 都填了才啟用；啟用後關閉自行註冊，本地帳號仍可登入
- 只看**一級單位**（`Employees[].ColNo`）是否在 `CYUT_ALLOWED_UNITS`（預設 `AW0`）；二級單位（`DepNo`，如 AW4）不參與判斷。檢查在 `App\Support\CyutSso::authorize()`
- 使用申請：其他單位的教職員與所有學生（包含有 AW0 工讀身分的）登入後導到 `/access-request`（身分存 session，不建立帳號），存在 `sso_requests`；核准＝寫入例外名單（沒有手動加入，一律走申請）。學生的單位會標示「學生」
- 例外名單：`sso_exceptions` 表，後台 `/admin/sso-exceptions`，能不能登入只看這份名單。停用的帳號即使在名單內也不能登入
- 學校帳號（`users.sso_account` 有值）與本地帳號**不合併**；學校帳號不能用密碼登入
- 被拒絕的登入會記在 log（帳號與單位代碼），GUID 與 token 不可寫入 log

---

## 前端設計規範

- **CSS 框架：** Tailwind CSS 4（設定寫在 `resources/css/app.css`，沒有 `tailwind.config.js`），搭配 `@tailwindcss/forms` 處理訂餐系統頁面的表單樣式；Starter Kit 的頁面（登入、設定）使用 Flux UI 元件
- **版面：** 訂餐系統頁面使用 `<x-app-layout>`（`resources/views/components/app-layout.blade.php`），外框是 Starter Kit 的 Flux 側邊欄（`resources/views/layouts/app/sidebar.blade.php`），導覽選單也在這裡
- **Alpine.js：** 由 Livewire 提供，**不要**在 `resources/js/app.js` 另外引入或啟動 Alpine，否則會載入兩份
- 訂餐系統頁面的連結不要加 `wire:navigate`（頁面內有自己的 `<script>`，需要完整重新載入）
- **RWD：** 以 Mobile First 為基礎，使用 Tailwind 斷點（`sm` / `md` / `lg` / `xl`）適配各裝置
- **深/淺色模式：** 使用 Tailwind `dark:` variant（`.dark` class），由 Flux 的 `$flux.appearance` 管理，設定存在 localStorage 的 `flux.appearance`（舊版的 `theme` 會自動轉換）；所有頁面元件須同時定義 light / dark 兩套樣式
- **介面語系：** `APP_LOCALE=zh_TW`；Starter Kit 的字串翻譯在 `lang/zh_TW.json`、`lang/zh_TW/*.php`
- 禁止使用 inline style 處理顏色與間距，一律透過 Tailwind class 管理

---

## 開發與部署

- 測試用 Docker 執行（主機 PHP 沒有 pdo_sqlite），見 `docker/README.md`；測試在 `tests/Feature/`，資料庫用 SQLite，正式環境是 MariaDB，查詢要兩邊都能跑
- 部署後要重建快取：`php artisan migrate --force`、`npm run build`、`php artisan config:cache`、`route:cache`、`view:cache`，再 reload php-fpm。**改了 `.env` 或 `config/` 一定要重跑 `config:cache`**
- 正式站**不可**執行 `migrate:fresh`、`db:wipe`、`db:seed`，會清掉或混入資料

## 版面一致

- 每頁用 `<x-ui.page>`（返回、右側按鈕、說明文字）；區塊標題用 `.ui-section`，標題右邊有按鈕時外包 `.ui-section-row`；區塊間距 `mb-6`
- 搜尋框 `<x-ui.search>`、數字卡 `<x-ui.stat>`、沒有資料 `<x-ui.empty>`，不要各頁自己刻
- 清單第一行 15px、第二行 13px；縮圖 `size-11 rounded-[8px]`；人用 `.ui-avatar`
- 新增、編輯表單：`width="narrow"`、一張 `ui-card-pad space-y-5`，右下角「取消」「儲存／新增」；標題寫「編輯用戶：名稱」
- 日期一律 `2026/12/24`；介面寫「電子郵件」，不寫 Email

## 篩選與操作紀錄

- 日期篩選一律用 `<x-ui.date-range>`（Vanilla Calendar Pro，一次選起訖；加 `single` 只選一天）；餐廳篩選用 `<x-ui.restaurant-select>`；其他下拉用 `<x-ui.select>`，需要搜尋時加 `:searchable="true"`
- 篩選一律用 `<x-ui.filter live="#list">`：改了就立即更新，沒有「套用」按鈕；清單和空狀態包在 `<div id="list">` 裡，會跟著條件改變的其他區塊（排序、匯出）也要列進 `live`
- 匯出 CSV 一律用 `App\Support\Csv`（Excel 可直接開、避免用戶輸入的文字被當成公式）
- 操作紀錄的文字集中在 `app/Support/ActivityText.php`。會記錄的 Model 新增欄位時，要在這裡補中文名稱；密碼、兩步驟驗證等機密只記有沒有變更，不記內容
- 數據統計的期間有「餐廳新增至今」「今年」（都算到今天為止）和「自訂範圍」（`preset=custom&from=&to=`）
- 圖片上傳一律經過 `App\Support\ImageUpload`（驗證規則、轉 WebP、縮到長邊 2400px），欄位用 `<x-ui.file>`
