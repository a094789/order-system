# 訂餐系統 (Order System) — CLAUDE.md

## 專案概覽

Laravel 13 訂餐系統，支援一般用戶線上訂餐與管理員後台管理。
採用儲值錢包制度：用戶預先儲值，訂餐時直接扣款。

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

## 用戶角色

系統分為兩種角色，透過 `role` 欄位區分（`user` / `admin`）。

### 一般用戶 (user)
- 登入後訂餐（限當日開放的餐廳菜單）
- 查看歷史訂餐紀錄
- 查看錢包餘額與扣款明細

### 管理用戶 (admin)
管理員擁有一般用戶的所有功能（訂餐、歷史紀錄、錢包餘額與明細），額外具備以下後台管理功能：
- 新增 / 編輯 / 刪除餐廳及菜單
- 設定每日開放訂餐的餐廳
- 手動儲值管理（現金收款後後台輸入金額）
- 多退少補功能（應對菜單漲價調整）
- 代替一般用戶進行訂餐操作
- 以自己身份直接訂餐（同一般用戶訂餐流程，錢包餘額亦同樣扣款）
- 啟用 / 停用一般用戶帳號（停用後該用戶無法登入及訂餐）

---

## 核心功能模組

### 1. 認證模組
- 使用 **Laravel Fortify**（Starter Kit 內建）處理登入、登出、註冊、忘記密碼、兩步驟驗證；路由由 Fortify 註冊，畫面在 `resources/views/pages/auth/`
- 功能開關在 `config/fortify.php`：目前啟用註冊、重設密碼、兩步驟驗證（使用者自行在「帳號安全」開啟）；**Email 驗證與 Passkey 關閉**
- 「帳號安全」（`/settings/security`）提供修改密碼與 2FA；「外觀」（`/settings/appearance`）切換深淺色。Starter Kit 的個人資料編輯與刪除帳號功能已移除（帳號由管理員管理，刪除帳號會連帶刪除訂單與錢包紀錄）
- **登入規則集中處理，所有登入方式都必須共用：**
  - `App\Actions\Auth\EnsureUserCanLogIn`：判斷帳號能否登入（停用帳號會被擋下）
  - `App\Http\Responses\LoginResponse`：登入後依角色導向，使用 `User::homeUrl()`（管理員 → 後台，一般用戶 → 訂餐頁）
  - `App\Http\Middleware\CheckActive`：每個請求再檢查一次，停用的帳號立即登出
- 密碼規則：`App\Rules\StrongPassword`（至少 8 碼，大寫／小寫／數字／符號至少三類），經由 `App\Concerns\PasswordValidationRules` 套用到註冊、重設密碼、修改密碼
- Middleware 保護各自路由

#### 未來串接 OpenID（OIDC）
預計使用 Laravel Socialite（搭配 SocialiteProviders 的 OIDC／Keycloak／Azure 等 provider）。實作時：
1. 新增 `user_identities` 資料表（`user_id`、`provider`、`provider_user_id`），不要在 `users` 加 `xxx_id` 欄位，以便支援多個提供者
2. 回呼（callback）找到或對應使用者後，**先呼叫 `EnsureUserCanLogIn`**，再 `Auth::login($user)`，最後 `redirect()->intended($user->homeUrl())`
3. 以 Email 對應既有的本地帳號；`users.email` 必須維持唯一
4. 只用 OpenID 登入的使用者可能沒有本地密碼，「確認密碼」頁面（`password.confirm`）需要另外處理

### 2. 餐廳與菜單管理（管理員）
- 餐廳：名稱、描述、圖片、狀態（啟用/停用）
- 菜單項目：名稱、價格、描述、分類、圖片、狀態
- 菜單價格異動時，記錄變更歷史

### 3. 每日訂餐設定（管理員）
- 每天設定一間或多間開放訂餐的餐廳
- 設定訂餐截止時間
- 未設定當日餐廳時，用戶無法訂餐

### 4. 訂餐流程（一般用戶）
- 瀏覽當日開放餐廳菜單
- 選擇餐點後確認訂單
- 系統檢查錢包餘額是否足夠
- 確認後即時扣款並建立訂單記錄

### 5. 錢包儲值模組
- **管理員手動儲值：** 收到用戶現金後，在後台輸入儲值金額，並填寫備註
- **多退少補：** 若菜單漲價或補差額，管理員可在儲值介面直接輸入負值或使用專屬補差額功能進行扣調
- 每筆儲值均記錄：操作管理員、金額、備註、時間
- 用戶可查看完整儲值與扣款明細

### 6. 代訂餐（管理員）
- 管理員選擇用戶帳號後，以該用戶身份進行訂餐操作
- 訂單記錄需標示為「管理員代訂」並記錄操作者

---

## 資料庫設計（主要資料表）

```
users
  id, name, email, password, role(user|admin), is_active(boolean, default:true), balance(decimal), timestamps

restaurants
  id, name, description, image_path, is_active, timestamps

menu_items
  id, restaurant_id, name, description, price(decimal), category, image_path, is_active, timestamps

daily_schedules
  id, restaurant_id, date, order_deadline, timestamps

orders
  id, user_id, daily_schedule_id, total_amount, note, proxy_admin_id(nullable), status, timestamps

order_items
  id, order_id, menu_item_id, quantity, unit_price, timestamps

wallet_transactions
  id, user_id, amount(decimal, 可為負值), type(topup|deduction|refund|adjustment), note, created_by(admin user_id), timestamps
```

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

```
/                       → 重導向（依 role）
/login                  → 登入頁

# 一般用戶路由 (middleware: auth, role:user)
/menu                   → 當日菜單 / 訂餐
/orders                 → 歷史訂餐紀錄
/wallet                 → 錢包餘額與明細

# 管理員路由 (middleware: auth, role:admin)
/admin/dashboard        → 後台首頁
/admin/restaurants      → 餐廳管理
/admin/restaurants/{id}/menu → 菜單管理
/admin/schedules        → 每日訂餐設定
/admin/users            → 用戶管理（啟用/停用帳號）/ 代訂餐
/admin/wallet           → 儲值管理
```

---

## 錢包邏輯規則

1. `balance` 欄位存放於 `users` 資料表，代表當前餘額
2. 每次異動（儲值 / 扣款 / 補差額）均寫入 `wallet_transactions`
3. 訂餐扣款與儲值操作皆須使用資料庫交易（`DB::transaction`）確保一致性
4. 餘額不足時禁止訂餐，回傳明確錯誤訊息；**一般用戶訂餐後餘額不得為負數**，扣款前須驗證 `balance >= 訂單總金額`
5. 多退少補（負值調整）由管理員在儲值頁面操作，需填寫原因備註

---

## 開發注意事項

- 使用 `Policy` 或 `Gate` 控制管理員功能的存取權限；管理員 (`role: admin`) 同時具備一般用戶所有路由的存取權，Middleware 檢查應允許 `admin` 通過 `role:user` 的保護
- 停用帳號（`is_active = false`）需在登入驗證及每個請求的 Middleware 中檢查，停用用戶應立即無法使用任何功能
- 菜單價格存於 `order_items.unit_price`（快照），不受後續菜單改價影響
- 代訂餐時 `orders.proxy_admin_id` 記錄操作管理員 ID；管理員自行訂餐時 `proxy_admin_id` 為 `null`，`user_id` 即為該管理員自身
- 前端使用 Blade + Vite；訂餐系統頁面是傳統的 Controller + Blade，Starter Kit 的設定頁是 Livewire 元件
- 測試：`tests/Feature/OrderSystem/` 涵蓋訂餐、錢包、管理員與登入規則。主機的 PHP 沒有 pdo_sqlite，請用 Docker 執行（見 `docker/README.md`）
- 金額計算統一使用 `bcmath` 擴充套件，避免浮點數誤差

---

## 常用指令

```bash
# 進入專案目錄
cd /var/www/order

# 建立 Migration
php artisan make:migration create_restaurants_table

# 建立 Model + Migration + Controller
php artisan make:model Restaurant -mc

# 建立 Seeder
php artisan make:seeder AdminUserSeeder

# 執行 Migration
php artisan migrate

# 執行所有 Seeder
php artisan db:seed

# 重設資料庫並重新 Seed
php artisan migrate:fresh --seed

# 前端資源編譯（開發）
npm run dev

# 前端資源編譯（正式）
npm run build

# 清除快取
php artisan optimize:clear
```

---

## 實作完成紀錄

> 以下為根據本文件規格，由 Claude Code 完成的所有實作項目。

---

### 資料庫 Migrations

| 檔案 | 說明 |
|------|------|
| `2026_01_01_000001_add_role_balance_to_users_table.php` | 在 `users` 表新增 `role`（預設 `user`）、`is_active`（預設 `true`）、`balance`（decimal）三個欄位 |
| `2026_01_01_000002_create_restaurants_table.php` | 建立 `restaurants` 表 |
| `2026_01_01_000003_create_menu_items_table.php` | 建立 `menu_items` 表，含外鍵 `restaurant_id` |
| `2026_01_01_000004_create_daily_schedules_table.php` | 建立 `daily_schedules` 表 |
| `2026_01_01_000005_create_orders_table.php` | 建立 `orders` 表，含 `proxy_admin_id`（代訂記錄） |
| `2026_01_01_000006_create_order_items_table.php` | 建立 `order_items` 表，`unit_price` 為快照價格 |
| `2026_01_01_000007_create_wallet_transactions_table.php` | 建立 `wallet_transactions` 表，`amount` 可為負值 |

---

### Models（`app/Models/`）

| 檔案 | 說明 |
|------|------|
| `User.php` | 更新：新增 `role`、`is_active`、`balance` 至 `$fillable`；加入 `isAdmin()` 方法；關聯 `orders`、`walletTransactions` |
| `Restaurant.php` | 新增：關聯 `menuItems`、`dailySchedules` |
| `MenuItem.php` | 新增：關聯 `restaurant`、`orderItems` |
| `DailySchedule.php` | 新增：關聯 `restaurant`、`orders`；含 `isDeadlinePassed()` 判斷截止時間 |
| `Order.php` | 新增：關聯 `user`、`dailySchedule`、`proxyAdmin`、`items` |
| `OrderItem.php` | 新增：關聯 `order`、`menuItem` |
| `WalletTransaction.php` | 新增：關聯 `user`、`creator` |

---

### Middleware（`app/Http/Middleware/`）

| 檔案 | 說明 |
|------|------|
| `RoleMiddleware.php` | 以 `role:user` / `role:admin` 保護路由；admin 可通過所有 `role:user` 路由 |
| `CheckActive.php` | 每個請求檢查 `is_active`，停用帳號立即登出並回傳錯誤訊息 |

**註冊位置：** `bootstrap/app.php`
- `CheckActive` 加入 `web` middleware group
- `RoleMiddleware` 以 alias `role` 註冊

---

### Controllers

#### 一般用戶（`app/Http/Controllers/`）

| 檔案 | 路由 | 說明 |
|------|------|------|
| `MenuController.php` | `GET /menu` | 查詢今日排程（過濾已截止），帶出餐廳與菜單 |
| `OrderController.php` | `GET /orders`、`POST /orders` | 歷史訂單列表；訂餐邏輯（截止驗證、餘額驗證、DB::transaction 扣款） |
| `WalletController.php` | `GET /wallet` | 錢包餘額與交易明細 |

#### 管理員（`app/Http/Controllers/Admin/`）

| 檔案 | 路由前綴 | 說明 |
|------|---------|------|
| `DashboardController.php` | `GET /admin/dashboard` | 統計：用戶數、餐廳數、今日訂單、今日營業額 |
| `RestaurantController.php` | `CRUD /admin/restaurants` | 餐廳 CRUD，支援圖片上傳 |
| `MenuItemController.php` | `CRUD /admin/restaurants/{id}/menu` | 菜單項目 CRUD，支援圖片上傳 |
| `ScheduleController.php` | `/admin/schedules` | 每日排程新增 / 刪除，防止同一餐廳同日重複排程 |
| `UserController.php` | `/admin/users` | 用戶列表、啟用/停用、代訂餐（含餘額檢查、`proxy_admin_id` 記錄） |
| `WalletController.php` | `/admin/wallet` | 手動儲值與負值調整（多退少補），防止扣超餘額 |

---

### Auth 更新

| 檔案 | 異動 |
|------|------|
| `AuthenticatedSessionController.php` | 登入後依 `role` 分流：admin → `/admin/dashboard`，user → `/menu` |
| `LoginRequest.php` | 驗證通過後額外檢查 `is_active`，停用帳號無法登入並回傳明確錯誤訊息 |

---

### Routes（`routes/web.php`）

```
/                       → 依 role 重導向（admin → /admin/dashboard；user → /menu）

# 一般用戶路由 (middleware: auth, role:user)
GET  /menu              → MenuController@index
POST /orders            → OrderController@store
GET  /orders            → OrderController@index
GET  /wallet            → WalletController@index

# 管理員路由 (middleware: auth, role:admin)
GET  /admin/dashboard                                → DashboardController@index
CRUD /admin/restaurants                              → RestaurantController
CRUD /admin/restaurants/{restaurant}/menu            → MenuItemController
GET  /admin/schedules                                → ScheduleController@index
POST /admin/schedules                                → ScheduleController@store
DEL  /admin/schedules/{schedule}                     → ScheduleController@destroy
GET  /admin/users                                    → UserController@index
PATCH /admin/users/{user}/toggle-active              → UserController@toggleActive
GET  /admin/users/{user}/proxy-order                 → UserController@proxyOrder
POST /admin/users/{user}/proxy-order                 → UserController@storeProxyOrder
GET  /admin/wallet                                   → AdminWalletController@index
POST /admin/wallet                                   → AdminWalletController@store
```

---

### Seeders（`database/seeders/`）

| 檔案 | 說明 |
|------|------|
| `AdminUserSeeder.php` | 建立預設帳號（見下表） |
| `DatabaseSeeder.php` | 呼叫 `AdminUserSeeder` |

**預設帳號：**

| Email | 密碼 | 角色 | 初始餘額 |
|-------|------|------|---------|
| `admin@example.com` | `password` | admin | $0 |
| `user@example.com` | `password` | user | $500 |

---

### Blade 版面與頁面

**版面更新：**
- `layouts/app.blade.php`：加入 dark mode 支援、全域 flash 訊息（success / errors）顯示
- `layouts/navigation.blade.php`：依 role 顯示不同導覽連結；admin 顯示角色 badge，user 顯示餘額

**一般用戶頁面（`resources/views/`）：**

| 檔案 | 說明 |
|------|------|
| `menu/index.blade.php` | 今日菜單；以 Alpine.js 實作數量加減、即時小計 |
| `orders/index.blade.php` | 歷史訂單列表，標示代訂記錄，分頁 |
| `wallet/index.blade.php` | 錢包餘額大字顯示；交易明細（儲值/扣款/調整 badge），分頁 |

**管理員頁面（`resources/views/admin/`）：**

| 檔案 | 說明 |
|------|------|
| `dashboard.blade.php` | 統計卡片 + 快捷入口 |
| `restaurants/index.blade.php` | 餐廳列表 |
| `restaurants/create.blade.php` | 新增餐廳表單 |
| `restaurants/edit.blade.php` | 編輯餐廳表單（含現有圖片預覽） |
| `menus/index.blade.php` | 菜單項目列表 |
| `menus/create.blade.php` | 新增菜單項目表單 |
| `menus/edit.blade.php` | 編輯菜單項目表單 |
| `schedules/index.blade.php` | 左側新增表單 + 右側排程列表（左右分欄） |
| `users/index.blade.php` | 用戶列表，啟用/停用切換，代訂餐入口 |
| `users/proxy-order.blade.php` | 代訂餐頁面（同一般用戶訂餐介面） |
| `wallet/index.blade.php` | 左側儲值表單 + 右側交易紀錄（含操作者） |

---

### 設定更新

| 檔案 | 異動 |
|------|------|
| `tailwind.config.js` | 新增 `darkMode: 'media'`（跟隨系統主題） |
| `.env` | `APP_NAME` 改為 `訂餐系統` |
| `bootstrap/app.php` | 註冊 `CheckActive` 與 `RoleMiddleware` |

---

### 初始化指令

```bash
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
```

---

## 更新紀錄 — 2026-05-29

---

### 1. 排程起訖時間

**新增 Migration**

| 檔案 | 說明 |
|------|------|
| `2026_01_01_000008_add_order_start_to_daily_schedules.php` | 在 `daily_schedules` 表新增 `order_start`（time，預設 `08:00`） |

**資料庫結構異動**

```
daily_schedules
  id, restaurant_id, date, order_start(新增), order_deadline, timestamps
```

**Model 更新：`DailySchedule.php`**
- `order_start` 加入 `$fillable`
- 新增 `isStarted()`：`now() >= order_start`
- 新增 `isOrderable()`：`isStarted() && !isDeadlinePassed()`（取代原本分散的判斷）

**Controller 更新**

| 檔案 | 異動 |
|------|------|
| `Admin\ScheduleController.php` | 新增 `order_start` 驗證（必填、格式 `H:i`、須早於 `order_deadline`） |
| `MenuController.php` | 改用 `isOrderable()` 過濾；額外查出今日尚未開始的排程（`$upcoming`）傳入 view |

**頁面更新**

| 檔案 | 異動 |
|------|------|
| `admin/schedules/index.blade.php` | 新增「開始時間」輸入欄（與截止時間並排）；列表新增「開始」欄 |
| `menu/index.blade.php` | 時間顯示改為 `08:00 – 10:00` 起訖格式；頂部新增藍色提示條，顯示今日尚未開始的排程 |

---

### 2. 截止前修改訂單

**Controller 更新：`OrderController.php`**

| 方法 | 路由 | 說明 |
|------|------|------|
| `edit()` | `GET /orders/{order}/edit` | 檢查訂單屬於目前用戶、排程為今日且 `isOrderable()`；帶出菜單與現有數量 |
| `update()` | `PATCH /orders/{order}` | 重算差額（`新金額 - 舊金額`）；正差補扣餘額，負差退回餘額；補扣寫入 `type=deduction`、退回寫入 `type=refund` 的 `wallet_transactions`（`adjustment` 只用於管理員手動調整） |

**限制規則**
- 代訂餐訂單（`proxy_admin_id != null`）不允許用戶自行修改
- 超過截止時間後修改按鈕自動消失
- 修改時若新總額 > 舊總額，驗證差額是否超過餘額

**頁面新增 / 更新**

| 檔案 | 異動 |
|------|------|
| `orders/edit.blade.php`（新增） | 同訂餐頁面介面；預填現有數量；顯示原始金額對比新小計 |
| `orders/index.blade.php` | 可修改訂單顯示綠色「截止 HH:MM 前可修改」標籤與「修改訂單」按鈕 |

**Routes 新增**

```
GET   /orders/{order}/edit   → OrderController@edit
PATCH /orders/{order}        → OrderController@update
```

---

### 3. 主題切換（淺色 / 深色 / 系統）

| 檔案 | 異動 |
|------|------|
| `tailwind.config.js` | `darkMode` 由 `'media'` 改為 `'class'`（交由 JS 控制） |
| `layouts/app.blade.php` | `<head>` 加入主題初始化腳本，讀取 `localStorage` 立即套用，防止閃爍 |
| `layouts/navigation.blade.php` | 右側加入三顆圖示切換鍵（☀️ 淺色 / 🖥 系統 / 🌙 深色），選擇存入 `localStorage` |

---

### 4. Dark Mode Nav 文字顏色修正

| 檔案 | 異動 |
|------|------|
| `components/nav-link.blade.php` | 加入 `dark:text-gray-300`、`dark:hover:text-white` 等深色模式樣式 |
| `components/responsive-nav-link.blade.php` | 同上，加入 dark mode 對應樣式 |
| `components/dropdown-link.blade.php` | 加入 `dark:text-gray-200`、`dark:hover:bg-gray-700` |
| `components/dropdown.blade.php` | `contentClasses` 預設加入 `dark:bg-gray-800` |

---

### 5. 其他修正

| 項目 | 說明 |
|------|------|
| UTF-8 BOM 移除 | PowerShell `Set-Content -Encoding utf8` 會加入 BOM 導致 PHP namespace 錯誤；已用 `[System.Text.UTF8Encoding]::new($false)` 批次修正全部 47 個 PHP / Blade 檔案 |
| `RegisteredUserController.php` | 註冊後重導向由 `route('dashboard')`（已不存在）改為 `route('menu.index')` |

---

## 更新紀錄 — 2026-05-29（圖片上傳限制）

### 圖片上傳格式與大小限制

**異動範圍：** 餐廳與菜單項目的圖片上傳欄位

**Controller 驗證規則異動**

| 檔案 | 原規則 | 新規則 |
|------|--------|--------|
| `Admin\RestaurantController.php`（store / update） | `nullable\|image\|max:2048` | `nullable\|file\|mimes:jpg,jpeg,png,gif,webp\|max:5120` |
| `Admin\MenuItemController.php`（store / update） | `nullable\|image\|max:2048` | `nullable\|file\|mimes:jpg,jpeg,png,gif,webp\|max:5120` |

**規則說明**
- `mimes:jpg,jpeg,png,gif,webp`：僅允許指定格式，其他格式（如 PDF、BMP、SVG 等）一律拒絕
- `max:5120`：上傳檔案不得超過 5120 KB（5 MB）；原本為 2048 KB（2 MB）
- 改用 `file` 取代 `image`，搭配 `mimes` 精確控制允許的 MIME 類型

**View 更新（提示文字）**

| 檔案 | 異動 |
|------|------|
| `admin/restaurants/create.blade.php` | 檔案輸入欄下方新增提示：「支援 JPG、PNG、GIF、WebP，最大 5MB」 |
| `admin/restaurants/edit.blade.php` | 同上 |
| `admin/menus/create.blade.php` | 同上 |
| `admin/menus/edit.blade.php` | 同上 |


---

## 更新紀錄 — 2026-05-29（時區修正、圖片調整、圖片刪除功能）

### 1. 應用程式時區修正

**問題：** `config/app.php` 的 `timezone` 預設為 `UTC`，導致 `now()->format('H:i:s')` 取得 UTC 時間，與伺服器的 CST（Asia/Taipei, UTC+8）不符，`DailySchedule::isStarted()` 判斷永遠為 false，造成時間內仍無法訂餐。

**修正：** `config/app.php` → `'timezone' => 'Asia/Taipei'`

---

### 2. 圖片格式限制更新（移除 GIF）

**Controller 驗證規則異動**

| 檔案 | 原規則 | 新規則 |
|------|--------|--------|
| `Admin\RestaurantController.php`（store / update） | `mimes:jpg,jpeg,png,gif,webp` | `mimes:jpg,jpeg,png,webp` |
| `Admin\MenuItemController.php`（store / update） | `mimes:jpg,jpeg,png,gif,webp` | `mimes:jpg,jpeg,png,webp` |

**View 提示文字異動**

| 檔案 | 原文字 | 新文字 |
|------|--------|--------|
| `admin/restaurants/create.blade.php` | 支援 JPG、PNG、GIF、WebP，最大 5MB | 支援 JPG、PNG、WebP，最大 5MB |
| `admin/restaurants/edit.blade.php` | 同上 | 同上 |
| `admin/menus/create.blade.php` | 同上 | 同上 |
| `admin/menus/edit.blade.php` | 同上 | 同上 |

---

### 3. 圖片刪除功能

**新增「刪除現有圖片」勾選框（僅在有圖片時顯示）**

| 檔案 | 異動 |
|------|------|
| `admin/restaurants/edit.blade.php` | 現有圖片下方新增紅色「刪除現有圖片」checkbox（`name="remove_image"`） |
| `admin/menus/edit.blade.php` | 同上 |

**Controller 邏輯更新**

| 檔案 | 異動 |
|------|------|
| `Admin\RestaurantController.php` | `update()` 加入 `remove_image` 處理：勾選時刪除 storage 檔案並將 `image_path` 設為 `null`；上傳新圖片時亦先刪除舊檔 |
| `Admin\MenuItemController.php` | 同上 |

兩個 controller 均新增 `use Illuminate\Support\Facades\Storage`。

---

### 4. 訂餐頁面顯示餐廳圖片

**檔案：** `resources/views/menu/index.blade.php`

- 餐廳有圖片時：在菜單項目上方顯示全寬橫幅圖片（高度 `h-40`），疊加漸層遮罩（`bg-gradient-to-t from-black/60`），餐廳名稱與訂餐時間以白色文字覆蓋於圖片底部
- 餐廳無圖片時：維持原本的純文字標題列

---

## 更新紀錄 — 2026-05-29（排程查看訂單 & 調整時間）

### 1. 排程詳情頁（查看訂單）

**新增路由**

```
GET   /admin/schedules/{schedule}   → ScheduleController@show    admin.schedules.show
PATCH /admin/schedules/{schedule}   → ScheduleController@update  admin.schedules.update
```

**ScheduleController 新增方法**

| 方法 | 說明 |
|------|------|
| `show()` | 載入排程及其所有訂單（含 user、proxyAdmin、items、menuItem），傳入 `show.blade.php` |
| `update()` | 支援兩種操作：傳入 `close_now=1` 立即截止（設為當下時間）；傳入新的 `order_start` / `order_deadline` 更新時間 |

**新增 View：`admin/schedules/show.blade.php`**

頁面分為四個區塊：

1. **頁首**：餐廳名稱 + 日期 + 狀態 badge（訂餐中 / 尚未開始 / 已截止）
2. **訂餐時間面板**：顯示目前起訖時間；「調整時間」可展開編輯表單（Alpine.js 切換）；今日且訂餐中額外顯示「立即截止」紅色按鈕（submit 前確認彈窗）
3. **統計卡片**：訂單筆數 / 訂餐人數 / 總金額（三格並排）
4. **訂單明細列表**：每筆訂單顯示用戶姓名、代訂標籤（若有）、下單時間、品項明細（名稱 × 數量 + 小計）、備註、右側訂單總金額

### 2. 排程列表更新（`admin/schedules/index.blade.php`）

- `ScheduleController::index()` 改為 eager load `orders` 關聯
- 列表欄位「開始」「截止」合併為「時間」欄（`08:00 – 10:00` 格式）
- 新增「訂單」欄：顯示已下單筆數 badge（有訂單為綠色，無訂單為灰色）
- 操作欄新增「查看」連結（→ `admin.schedules.show`）

---

## 更新紀錄 — 2026-05-29（訂餐流程改版：先選餐廳）

### 訂餐頁面拆分為兩層

**原本流程：** `/menu` 直接顯示今日可訂餐的菜單（已過濾 `isOrderable()`）

**新流程：**
1. `/menu` → 今日所有排程餐廳卡片（不限時間狀態）
2. `/menu/{schedule}` → 選定餐廳的點餐頁面

---

### Routes 異動

| 路由 | 說明 |
|------|------|
| `GET /menu` | 不變（name: `menu.index`），但邏輯改為列出所有今日排程 |
| `GET /menu/{schedule}` | 新增（name: `menu.show`），個別餐廳的點餐表單 |

---

### MenuController 改動

| 方法 | 說明 |
|------|------|
| `index()` | 查出今日所有排程（含 restaurant），依 `order_start` 排序，不過濾時間；移除 `$upcoming` 變數 |
| `show(DailySchedule $schedule)` | 新增；只允許今日排程（否則 404）；載入 restaurant 及其 active menuItems |

---

### Views

**`menu/index.blade.php`（改寫）**

卡片格狀（1/2/3 欄）。每張卡片：
- 餐廳橫幅圖片（有圖片時）或灰色佔位圖示（無圖片時）
- 右上角狀態 badge：`訂餐中`（綠）/ `HH:MM 開始`（藍）/ `已截止`（灰）
- 已截止的卡片整體 `opacity-60`
- 底部顯示餐廳名稱、起訖時間、操作提示文字
- 點擊整個卡片進入 `menu.show`

**`menu/show.blade.php`（新增）**

- 頁首有返回箭頭（← 今日訂餐）
- 若餐廳有圖片，顯示全寬橫幅（`h-44`）+ 漸層遮罩
- 依狀態顯示提示橫幅：
  - 尚未開始 → 藍色提示（顯示開始時間）
  - 已截止 → 灰色提示
- 菜單卡片網格（同原來 menu/index 的品項卡片）
  - 訂餐中：顯示加減數量控件（Alpine.js）
  - 非訂餐中：數量位置顯示「—」
- 訂餐中才顯示備註欄、餘額、小計、確認訂餐按鈕

---

## 更新紀錄 — 2026-05-29（菜單顯示未來排程）

### 改動說明

原本 `/menu` 只顯示今日排程；現在改為顯示今日及未來所有已安排的排程，讓用戶預覽即將開放的菜單。

### MenuController 更新

| 方法 | 異動 |
|------|------|
| `index()` | 查詢條件改為 `date >= today()`，依日期、起始時間排序，結果以日期 `groupBy` 分組 |
| `show()` | 限制放寬：原本只允許今日（`isToday()`），改為允許今日及未來（`!isPast()`），過去日期回傳 404 |

### `menu/index.blade.php` 更新

- 依日期分組顯示，每組有日期標題（`mm/dd（週X）` + 今天 badge）
- 卡片狀態 badge 新增「預告」（藍色）對應未來日期
- 未來日期卡片底部提示「點此預覽菜單」
- 今日已截止卡片維持半透明（`opacity-60`）

### `menu/show.blade.php` 更新

狀態提示橫幅依四種情況顯示：

| 狀態 | 顏色 | 文字 |
|------|------|------|
| 未來日期 | 藍色 | 顯示日期 + 訂餐時間窗口，說明屆時才可下單 |
| 今日尚未開始 | 黃色 | 顯示開始時間與截止時間 |
| 今日已截止 | 灰色 | 顯示截止時間 |
| 今日訂餐中 | （無橫幅） | 直接顯示可操作的訂餐表單 |

---

## 更新紀錄 — 2026-05-29（訂餐驗證錯誤修正）

### 問題

送出訂單時出現 `The items.X field must be an integer` 驗證錯誤。

**根本原因：** Alpine.js 的 `x-model` 以元件資料（`quantities: {}`）為主，初始化時 `quantities[id]` 為 `undefined`，渲染到 `<input>` 後值為空字串 `""`。Laravel 的 `integer` 驗證規則不接受空字串，即使該品項數量為 0 也會報錯。

### 修正

**1. Controller 驗證規則（`OrderController.php`）**

`store()` 與 `update()` 的 `items.*` 驗證規則：
- 原：`integer|min:0`
- 新：`nullable|integer|min:0`

Laravel 的 `ConvertEmptyStringsToNull` middleware（web group）會將空字串轉為 null，`nullable` 允許 null 通過，`buildOrderLines()` 收到 null 時 `$qty <= 0` 條件為 true 會直接跳過，行為正確。

**2. Alpine.js 初始化（`menu/show.blade.php`、`orders/edit.blade.php`）**

| 檔案 | 原本 | 修正 |
|------|------|------|
| `menu/show.blade.php` | `quantities: {}` | `quantities: @json($menuItems->pluck('id')->mapWithKeys(fn($id) => [$id => 0]))` |
| `orders/edit.blade.php` | `quantities: @json($currentQty)` | `quantities: Object.assign( 所有品項預設 0, @json($currentQty) )` |

兩個檔案的所有品項 id 在初始化時就對應到整數 0，確保 Alpine 不會送出空字串。`orders/edit.blade.php` 用 `Object.assign` 將 0 底層疊加現有訂單數量，保持預填功能正常。

---

## 更新紀錄 — 2026-05-29（排程餐廳搜尋、圖片 lightbox、其他修正）

### 1. 排程頁餐廳可搜尋下拉選單

**檔案：** `admin/schedules/index.blade.php`

將原本的 `<select>` 改為 Alpine.js 可搜尋下拉選單：

- 點擊按鈕展開清單，搜尋框即時過濾餐廳名稱（不分大小寫）
- 選中後名稱顯示於按鈕，`<input type="hidden" name="restaurant_id">` 傳值給後端
- 有選擇時顯示「清除選擇」按鈕；點清單外部自動收起
- **實作方式：** Alpine 資料定義在頁尾 `<script>` 的 `restaurantPicker()` 函式內，`x-data="restaurantPicker()"` 呼叫之

> **注意：** `@json()` 輸出含雙引號的 JSON，若直接放在 `x-data="..."` HTML attribute 中會破壞 HTML 解析導致亂碼。正確做法是將含 `@json()` 的資料移到 `<script>` 函式中，`x-data` 只填函式名稱。

---

### 2. 訂餐頁餐廳圖片 Lightbox（`menu/show.blade.php`）

- 點擊餐廳橫幅圖片可全螢幕放大查看（供店家放餐單圖片用途）
- 實作：Alpine.js `open` 狀態 + `x-show` 遮罩層
- 容器 `max-w-2xl`、圖片 `max-h-[70vh]`、`object-contain` 等比縮放
- 關閉方式：點圖片外黑色區域、右上角 ✕ 按鈕、按 `Esc`
- hover 時左上角顯示放大鏡圖示提示

---

### 3. 菜單顯示未來排程（補充前次記錄）

`/menu` 改為顯示今日及所有未來排程，依日期分組，讓用戶預覽即將開放的菜單但無法提前訂餐。

---

## 更新紀錄 — 2026-05-29（後台搜尋功能 & 分頁調整）

### 1. 餐廳管理搜尋（`admin/restaurants`）

**Controller（`Admin\RestaurantController@index`）**
- 加入 `Request $request` 參數
- `?search=` 關鍵字過濾餐廳名稱（`name LIKE %keyword%`）
- 改為 `paginate(20)->withQueryString()` 確保分頁帶搜尋參數

**View（`admin/restaurants/index.blade.php`）**
- 表格上方新增搜尋列（GET 表單）
- 有關鍵字時顯示「清除」按鈕
- 無結果時顯示「找不到符合「...」的餐廳」

---

### 2. 用戶管理搜尋（`admin/users`）

**Controller（`Admin\UserController@index`）**
- 加入 `Request $request` 參數
- `?search=` 同時搜尋 `name` 與 `email`（OR 條件）
- 改為 `paginate(20)->withQueryString()`

**View（`admin/users/index.blade.php`）**
- 表格上方新增搜尋列（GET 表單，placeholder「搜尋姓名或 Email」）
- 有關鍵字時顯示「清除」按鈕；無結果提示搜尋詞

---

### 3. 儲值管理交易紀錄搜尋 & 分頁（`admin/wallet`）

**Controller（`Admin\WalletController@index`）**
- 加入 `Request $request` 參數
- `?search=` 透過 `whereHas('user', ...)` 依用戶姓名或 Email 過濾交易紀錄
- 分頁由 `paginate(30)` 改為 `paginate(10)`（每頁 10 筆）
- `withQueryString()` 確保分頁連結帶搜尋參數

**View（`admin/wallet/index.blade.php`）**
- 交易紀錄標題下方新增搜尋列（GET 表單）
- 有關鍵字時顯示「清除」按鈕；無結果提示搜尋詞

---

## 更新紀錄 — 2026-05-29（用戶角色管理 & 管理員錢包）

### 1. 用戶角色切換

**新增路由**
```
PATCH /admin/users/{user}/toggle-role  → UserController@toggleRole  admin.users.toggle-role
```

**UserController 異動**

| 方法 | 異動 |
|------|------|
| `index()` | 改為顯示所有用戶（排除自身），移除 `role = 'user'` 限制 |
| `toggleActive()` | 防護改為 `$user->id === auth()->id()` abort(403)，不再限制只有 admin 才擋 |
| `toggleRole()`（新增） | 在 `user` ↔ `admin` 之間切換；自身不可操作（abort 403） |

**View（`admin/users/index.blade.php`）**
- 新增「角色」欄：管理員顯示紫色 badge，一般用戶顯示灰色 badge
- 操作欄新增「設為管理員」（紫色）/ 「降為用戶」（橙色）按鈕，點擊前有確認彈窗
- 代訂餐按鈕僅在 `role = 'user'` 且啟用時顯示

---

### 2. 管理員可儲值自己的錢包

**AdminWalletController 異動**

用戶下拉清單查詢條件由 `where('role', 'user')->where('is_active', true)` 改為 `where('is_active', true)`，使所有活躍用戶（含管理員）均可被儲值。排序改為先依 `role` 再依 `name`。

**View（`admin/wallet/index.blade.php`）**

下拉選項在管理員用戶名稱後加上 `[管理員]` 標籤，方便辨識。

---

## 更新紀錄 — 2026-05-29（儲值管理用戶選擇器 & 導覽列調整）

### 1. 儲值管理用戶選擇改為可搜尋下拉

**問題：** 原本儲值管理表單的用戶選擇使用 `<select>`，用戶數量多時難以快速找到目標用戶。

**異動：`admin/wallet/index.blade.php`**
- 將 `<select>` 替換為與排程頁相同的 Alpine.js 可搜尋下拉選單
- 可同時搜尋姓名或 Email 關鍵字即時篩選
- 選項顯示用戶名稱、`[管理員]` 標籤（如適用）、目前餘額
- 有「清除選擇」按鈕；點選單外部自動收起
- 驗證失敗後回頁面時，透過 `old('user_id')` 自動恢復已選用戶

**技術說明**
- `@json()` 多行 PHP 陣列放在 `<script>` 函式外層的 `@json()` 呼叫會導致 Blade ParseError（Blade 的括號解析不追蹤 `[` / `]`）。
- 解法：在 `AdminWalletController@index` 先以 PHP 預處理：`$usersJson = $users->map(...)->values()->all()`，view 只用 `@json($usersJson)` 單一變數。

---

### 2. 管理員導覽列調整

**檔案：`layouts/navigation.blade.php`**

| 項目 | 異動 |
|------|------|
| 移除「後台首頁」連結 | 點擊左上角「訂餐系統」Logo 即可回到後台首頁，不需重複連結 |
| 新增「我的訂單」連結 | 管理員可直接進入 `/orders`（自己的訂單紀錄） |
| 新增「我的錢包」連結 | 管理員可直接進入 `/wallet`（自己的錢包與明細） |
| 右上角帳戶按鈕顯示餘額 | 原本管理員只顯示「管理員」badge；現在 badge 後額外顯示 `NT$xxx` 餘額 |

（以上變更同時適用桌面版與手機版 hamburger 選單）

---

## 更新紀錄 — 2026-05-29（訂餐菜單篩選功能）

**檔案：`resources/views/menu/index.blade.php`**

在菜單列表頂部新增篩選列，全程 Alpine.js 客戶端篩選，不需重載頁面。

### 狀態篩選

三個圓角 chip 按鈕，點擊切換啟用 / 停用：

| Chip | 對應狀態 | 顏色 | 預設 |
|------|---------|------|------|
| 訂餐中 | `isOrderable()` 為 true | 綠色 | 啟用 |
| 預告 | 尚未開始（含今日未開始 + 未來日期） | 藍色 | 啟用 |
| 已截止 | `isDeadlinePassed()` 為 true | 灰色 | 停用 |

預設顯示「訂餐中 + 預告」，隱藏已截止，解決截止排程堆積問題。

### 日期範圍篩選

兩個 `<input type="date">` 欄位：「從」與「到」，可各自獨立填寫：
- 只填「從」：顯示該日期之後的排程
- 只填「到」：顯示該日期之前的排程
- 兩者都填：顯示範圍內排程
- 都空白：顯示全部日期
- 有填入時顯示「清除」按鈕

### 技術實作

- `@php` 區塊預先計算每個排程的 `statusKey`（`orderable` / `preview` / `passed`）及每個日期的狀態集合（`$dateStatusMap`）
- Alpine 函式 `menuFilter()` 的 `showDate()` 同時檢查日期範圍與狀態，日期內無可見排程時整個日期標題組也隱藏
- `hasAnyVisible()` 計算是否有任何可見項目，全部被篩掉時顯示「沒有符合篩選條件的排程」

---

## 更新紀錄 — 2026-05-29（排程可訂餐時間支援跨日期範圍）

### 需求

原本訂餐開始時間與截止時間均預設為排程日（`date`）當天，無法設定跨日的訂餐窗口。

### 資料庫異動

**新增 Migration：`2026_01_01_000009_add_date_range_to_daily_schedules.php`**

```
daily_schedules 新增欄位：
  order_start_date    date  nullable  — 訂餐開始日期（null = 同 date）
  order_deadline_date date  nullable  — 訂餐截止日期（null = 同 date）
```

### Model 更新：`DailySchedule.php`

| 異動 | 說明 |
|------|------|
| `$fillable` 新增 `order_start_date`、`order_deadline_date` | |
| `casts()` 新增兩個欄位轉為 `'date'` | |
| `orderStartAt()` 新增 | 回傳 Carbon datetime（`order_start_date ?? date` + `order_start`） |
| `orderDeadlineAt()` 新增 | 回傳 Carbon datetime（`order_deadline_date ?? date` + `order_deadline`） |
| `isStarted()` 更新 | 改為 `now() >= orderStartAt()`（原本只比較時間字串） |
| `isDeadlinePassed()` 更新 | 改為 `now() > orderDeadlineAt()`（原本只比較時間字串） |
| `orderStartDisplay()` 新增 | 若開始日期與排程日不同則顯示 `m/d HH:MM`，否則只顯示 `HH:MM` |
| `orderDeadlineDisplay()` 新增 | 同上，用於截止時間顯示 |

### Controller 更新

**`Admin\ScheduleController.php`**

| 方法 | 異動 |
|------|------|
| `store()` | 新增 `order_start_date`、`order_deadline_date` 驗證；`order_deadline_date` 加 `before_or_equal:date`（截止日不可超過排程日）；改用 Carbon 比較完整 datetime 確認截止晚於開始 |
| `update()` | 同上；因 `date` 不在 request 中，截止日超範圍改為手動比較並回傳錯誤 |
| `update()` close_now | 更新為同時設定 `order_deadline_date = today` 與 `order_deadline = now()` |

**`MenuController.php`**

| 方法 | 異動 |
|------|------|
| `index()` | 查詢條件改為 `COALESCE(order_deadline_date, date) >= today()`，確保截止日在今天或之後的排程都列出（含今日已截止的，供篩選器使用） |
| `show()` | 允許查看截止日為今天（即使時間已過）；昨天以前截止的回 404 |

**`MenuController` 訂餐狀態計算**

移除了 `$isToday` 限制，狀態改由 model 方法 `isOrderable()` / `isDeadlinePassed()` 決定，正確處理跨日訂餐窗口。

### View 更新

| 檔案 | 異動 |
|------|------|
| `admin/schedules/index.blade.php` | 新增排程建立表單：開始 / 截止各增一個「日期」欄位（選填，空白 = 同排程日）；列表時間欄改用 `orderStartDisplay()` / `orderDeadlineDisplay()` |
| `admin/schedules/show.blade.php` | 時間編輯表單新增開始 / 截止日期欄位；狀態 badge 移除 `isToday()` 限制，改直接用 model 方法；立即截止按鈕條件同步更新 |
| `menu/index.blade.php` | 狀態計算移除 `$isToday` 判斷；預告 badge 顯示開始日時（跨日時格式為 `m/d HH:MM`） |
| `menu/show.blade.php` | 提示橫幅改為：未開始顯示「將於 m/d H:i 開放，截止 m/d H:i」；已截止顯示「訂餐已截止（m/d H:i）」 |

### 驗證規則

截止日期（`order_deadline_date`）不可超過排程日（`date`）。原因：截止時間超過排程日當天 23:59 無實際意義，且容易誤設遠未來日期。

---

## 更新紀錄 — 2026-05-29（排程截止後不可刪除）

**需求：** 訂餐截止後，排程已有訂單紀錄，不應被刪除以保留歷史資料。

### Controller：`Admin\ScheduleController@destroy`

新增防護：若 `$schedule->isDeadlinePassed()` 則重導向並回傳錯誤訊息「訂餐截止後不可刪除排程」，不執行刪除。

### View：`admin/schedules/index.blade.php`

已截止的排程：
- 刪除按鈕隱藏，改顯示灰色「已截止」文字
- 前端防護為 UX 優化，後端防護確保安全

---

## 更新紀錄 — 2026-05-29（代訂餐改為兩步驟流程）

### 問題

舊版代訂餐頁面的問題：
1. 只能代訂「今日」排程（`where('date', today())`）
2. 多個餐廳並排於同一表單，含多個 `<input type="hidden" name="schedule_id">` 導致只有最後一個 ID 被提交
3. `quantities: {}` 未初始化為 0，可能送出空字串

### 新流程（同一般用戶兩步驟訂餐）

**步驟 1：排程列表** `GET /admin/users/{user}/proxy-order`
- 使用與 MenuController 相同的查詢邏輯：`COALESCE(order_deadline_date, date) >= today()`
- 僅顯示 `isOrderable()` 的排程（訂餐窗口開放中）
- 卡片式列表，點擊進入步驟 2

**步驟 2：填寫訂單** `GET /admin/users/{user}/proxy-order/{schedule}` （新路由）
- 顯示餐廳圖片、菜單、數量加減
- `quantities` 全部初始化為 0（修正舊版 bug）
- 單一 `schedule_id` hidden input（修正舊版多個的 bug）
- 顯示用戶名稱與餘額
- 提交至 `POST /admin/users/{user}/proxy-order`

### Routes 異動

```
新增：GET /admin/users/{user}/proxy-order/{schedule}  → UserController@proxyOrderShow  admin.users.proxy-order.show
```

### Controller 異動：`Admin\UserController`

| 方法 | 異動 |
|------|------|
| `proxyOrder()` | 改為回傳排程列表頁，查詢邏輯同 MenuController，只顯示 `isOrderable()` 排程 |
| `proxyOrderShow()` 新增 | 驗證排程 `isOrderable()`；載入菜單；回傳訂單填寫頁 |
| `storeProxyOrder()` | 截止時間驗證改為 `!isOrderable()`（確認已開始且未截止）；`items.*` 驗證加 `nullable` |

### View 異動

| 檔案 | 異動 |
|------|------|
| `admin/users/proxy-order.blade.php` | 改寫為排程卡片列表頁，同 `menu/index` 風格 |
| `admin/users/proxy-order-form.blade.php` 新增 | 訂單填寫頁，同 `menu/show` 風格，含餐廳橫幅、菜單卡片、數量控制、備註、用戶餘額顯示 |

---

## 更新紀錄 — 2026-05-29（訂單品項名稱快照 & 外鍵保護）

### 問題

刪除菜單品項時，歷史訂單中對應的 `order_items` 記錄因外鍵 `cascadeOnDelete()` 而一併被刪除，導致歷史訂單紀錄遺失。另外品項名稱本身沒有快照，僅靠關聯取得，品項刪除後名稱無從顯示。

### 資料庫異動

**新增 Migration：`2026_01_01_000010_add_item_name_to_order_items.php`**

| 操作 | 說明 |
|------|------|
| 新增 `item_name varchar nullable` | 下單時快照品項名稱 |
| `menu_item_id` 改為 nullable | 允許品項被刪除後欄位設為 null |
| 外鍵由 `cascadeOnDelete` 改為 `nullOnDelete` | 刪除品項時 `menu_item_id` 設為 null，order_item 本身保留 |

**資料庫結構異動**

```
order_items
  原：menu_item_id  unsignedBigInteger  NOT NULL  FK → menu_items CASCADE
  新：menu_item_id  unsignedBigInteger  nullable  FK → menu_items SET NULL
  新增：item_name   varchar(255)        nullable
```

### Model 更新：`OrderItem.php`

| 異動 | 說明 |
|------|------|
| `$fillable` 新增 `item_name` | |
| `displayName()` 新增 | Fallback 邏輯：① `item_name`（快照）→ ② `menuItem->name`（migration 前的舊訂單）→ ③ `'（已刪除）'`（品項已刪且無快照） |

### Controller 更新

| 檔案 | 方法 | 異動 |
|------|------|------|
| `OrderController.php` | `buildOrderLines()` | `$lines[]` 新增 `'item_name' => $item->name` |
| `Admin\UserController.php` | `storeProxyOrder()` | `$orderLines[]` 新增 `'item_name' => $item->name` |

### View 更新

| 檔案 | 原本 | 修正 |
|------|------|------|
| `orders/index.blade.php` | `$item->menuItem->name` | `$item->displayName()` |
| `admin/schedules/show.blade.php` | `$item->menuItem->name` | `$item->displayName()` |

### Fallback 行為說明

| 情境 | `item_name` | `menuItem` | 顯示結果 |
|------|------------|------------|---------|
| migration 後建立的訂單，品項存在 | 有值 | 有值 | 顯示快照名稱 |
| migration 後建立的訂單，品項已刪除 | 有值 | null | 顯示快照名稱（✅ 正確保留） |
| migration 前建立的訂單，品項存在 | null | 有值 | 顯示關聯名稱 |
| migration 前建立的訂單，品項已刪除 | null | null | 顯示「（已刪除）」 |


不小把主機刪除了全部重新來過
目前執行過指令
sudo apt update && sudo apt upgrade -y
sudo apt install -y php php-cli php-fpm php-mbstring php-xml php-bcmath \
  php-curl php-zip php-tokenizer php-mysql php-gd php-intl \
  php-redis php-imagick unzip curl
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo apt install -y mariadb-server mariadb-client
sudo systemctl start mariadb
sudo systemctl enable mariadb
CREATE DATABASE laravel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'wcyu'@'localhost' IDENTIFIED BY 'Leo891211@';
GRANT ALL PRIVILEGES ON laravel_db.* TO 'wcyu'@'localhost';
FLUSH PRIVILEGES;
EXIT;
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
cd /var/www
sudo composer create-project laravel/laravel order-system
sudo chown -R $USER:www-data /var/www/order-system
sudo chmod -R 775 /var/www/order-system/storage /var/www/order-system/bootstrap/cache
cd /var/www/order-system
composer require laravel/breeze --dev
php artisan breeze:install blade
npm install && npm run build
php artisan migrate
sudo apt install -y phpmyadmin
nano /etc/nginx/sites-available/order-system
server {
    listen 80;
    server_name _;
    root /var/www/order-system/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}

nano /etc/nginx/sites-available/phpmyadmin
server {
    listen 8080;
    server_name _;
    root /usr/share/phpmyadmin;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
sudo ln -s /etc/nginx/sites-available/order-system /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/phpmyadmin /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

## 更新紀錄 — 2026-06-16

---

### 1. 管理員編輯用戶資料

**新增自訂驗證規則：`app/Rules/StrongPassword.php`**

密碼驗證邏輯：
- 長度至少 8 個字元
- 需包含「大寫字母、小寫字母、數字、特殊符號」四類中的至少三類

**Controller 異動**

| 檔案 | 異動 |
|------|------|
| `Auth\RegisteredUserController.php` | 密碼驗證改用 `new StrongPassword()` 取代 `Rules\Password::defaults()` |
| `Admin\UserController.php` | 新增 `edit()` 方法（回傳編輯頁）；新增 `update()` 方法（選填密碼、`Validator::make()` 模式，失敗時 flash `edit_user_id`） |

**新增路由**

```
GET   /admin/users/{user}/edit   → UserController@edit    admin.users.edit
PATCH /admin/users/{user}        → UserController@update  admin.users.update
```

**View 異動**

| 檔案 | 異動 |
|------|------|
| `admin/users/edit.blade.php`（新增） | 編輯用戶頁面：名稱、Email、選填密碼 / 確認密碼，含驗證錯誤提示與 `old()` 預填 |
| `admin/users/index.blade.php` | 桌面表格與手機卡片各新增青色「編輯」按鈕，連結至 `admin.users.edit` |
| `auth/register.blade.php` | 密碼欄位下方新增密碼規定說明（至少 8 字元 + 三類字元要求） |

---

### 2. 排程列表排序與時間格式

**`DailySchedule.php` 異動**

- `orderStartDisplay()` 與 `orderDeadlineDisplay()` 統一改為永遠顯示 `mm/dd HH:MM` 格式（不再依跨日與否有不同格式）

**`Admin\ScheduleController.php` 異動**

- `index()` 預設排序改為 `date ASC`（最近日期優先）
- 新增 `?sort=` / `?dir=` 查詢參數支援欄位排序
- `sort=start` 依 `COALESCE(order_start_date, date)` + `order_start` 排序
- `$sort` / `$dir` 傳入 view

**`admin/schedules/index.blade.php` 異動**

- 「日期」欄與「時間」欄改為可點擊排序表頭
- 箭頭 SVG 根據方向 / 是否為作用欄顯示 / 淡化
- 連結使用 `request()->fullUrlWithQuery([...])` 保留現有篩選參數

---

### 3. 文字欄位長度限制與剩餘字數計數器

**Controller 驗證規則異動**

| 檔案 | 欄位 | 新限制 |
|------|------|--------|
| `Admin\RestaurantController.php`（store / update） | `name` | `max:20` |
| `Admin\RestaurantController.php`（store / update） | `description` | `nullable\|string\|max:20` |
| `Admin\MenuItemController.php`（store / update） | `name` | `max:20` |
| `Admin\MenuItemController.php`（store / update） | `description` | `nullable\|string\|max:20` |
| `Admin\MenuItemController.php`（store / update） | `category` | `max:20` |
| `OrderController.php`（store / update） | `note` | `nullable\|string\|max:20` |

**View 異動（`maxlength` + 剩餘字數計數器）**

| 檔案 | 欄位 |
|------|------|
| `admin/restaurants/create.blade.php` | 名稱 `maxlength="20"`；描述加 Alpine 計數器（`x-data="{ left: ... }"`，`x-on:input` 即時更新，≤5 字時紅字提示） |
| `admin/restaurants/edit.blade.php` | 同上，初始 `left` 計算含 `old()` fallback |
| `admin/menus/create.blade.php` | 名稱、分類 `maxlength="20"`；描述加 Alpine 計數器 |
| `admin/menus/edit.blade.php` | 同上，初始 `left` 含 `old()` fallback |
| `menu/show.blade.php` | 備註欄位加 Alpine 計數器（使用獨立 `x-data="{ noteLeft: 20 }"`，避免與外層 `orderForm()` 狀態衝突） |

> **技術注意：** 計數器使用 `mb_strlen($value, 'UTF-8')` 計算初始值（正確處理中文字元）；Blade 模板中使用 `x-on:input` 而非 `@input`（避免 Blade 指令解析衝突）。

---

### 4. 數量輸入欄位改進

**`menu/show.blade.php` 異動**

| 項目 | 說明 |
|------|------|
| 欄位寬度 | `w-12` → `w-16`，容納雙位數顯示 |
| 移除 `readonly` | 允許直接手動輸入數字 |
| 新增 `max="999"` | HTML 層級限制最大值 |
| `x-on:change` clamp | 輸入後強制 clamp 至 `[1, 999]`（0 以下補回 1） |
| `increment()` 上限 | `Math.min(999, ...)` 防止超過 999 |
| 移除上下增減箭頭 | 新增 `qty-input` class + `<style>` 區塊，以 `::webkit-outer-spin-button` / `::webkit-inner-spin-button` pseudo-element CSS 隱藏原生 spinner |

> **技術注意：** Inline style 無法選取偽元素（`::webkit-outer-spin-button`），必須用 `<style>` 區塊；且 `appearance:textfield` 在 Chrome 中會重新啟用 spinner，應使用 `appearance:none` 或保持未設定。

---

## 更新紀錄 — 2026-12-14（套件更新與 Docker 化）

- Laravel 13.14 → 13.46，其餘 Composer 套件更新至最新相容版本（`composer audit` 無漏洞；Guzzle 隨框架升至 8.x，專案未直接使用）
- npm 套件更新，修正 Vite 等 9 個安全漏洞（`npm audit` 無漏洞）；concurrently 升至 10.x
- Tailwind CSS 維持 3.x（升級 4.x 需改寫設定與樣式，另案評估）
- 新增 `Dockerfile`、`compose.yaml`、`docker/`：nginx、PHP-FPM、MariaDB 三個容器，`storage/` 與資料庫使用 volume
- 測試改在 Docker 的 `test` stage 執行（主機 PHP 沒有 pdo_sqlite）；Breeze 預設的 15 個測試與目前系統行為不符，升級前即失敗

---

## 更新紀錄 — 2026-12-14（改用 Livewire Starter Kit）

- 專案骨架改為 Laravel Livewire Starter Kit：Fortify、Livewire 4、Flux UI 2、Tailwind CSS 4；移除 Laravel Breeze 與 9 個 Breeze 認證 Controller
- 資料庫結構不變，只新增兩個 migration：`add_two_factor_columns_to_users_table`（2FA 欄位）、`create_passkeys_table`（Passkey 目前關閉，資料表先建立）
- 舊頁面以 `@tailwindcss/upgrade` 轉換為 Tailwind 4，放進 Starter Kit 的側邊欄版面；深色模式的中性灰覆寫樣式搬到 `resources/css/app.css`
- 新增 `lang/zh_TW`，需在 `.env` 設定 `APP_LOCALE=zh_TW`
- 不再使用 `doctrine/dbal`（Laravel 11 起不需要）
- 以正式資料庫的複本演練：migration 只新增上述兩項、既有帳號可正常登入、各頁面與圖片正常


---

## 更新紀錄 — 2026-12-15（商品種類與飲料甜度冰塊）

### 功能
- 商品新增「商品種類」：餐點（`food`）、飲料（`drink`），定義在 `App\Enums\MenuItemType`。後台新增／編輯商品時用下拉選單選擇；原本的「分類」文字欄仍是點餐頁的分組標題。
- 飲料點餐時必須選甜度與冰塊。選項全系統共用、店家不可自訂，寫在 `config/ordering.php`（`sugar_levels`、`ice_levels`）。
- 同一飲料不同甜度冰塊會拆成不同明細行；相同組合會合併數量。

### 資料庫異動（`2026_12_15_000001_add_item_type_and_drink_options`）
- `menu_items.type`：string(20)，預設 `food`，既有商品全部視為餐點。
- `order_items.sugar`、`order_items.ice`：string(20) nullable，存選項文字快照，修改設定檔不影響舊訂單。

### 程式結構
- `App\Support\OrderLineBuilder`：下單、改單、代訂共用。`rules()` 為表單驗證規則，`build()` 驗證甜度冰塊並產生明細與總額，`formConfig()` 產生前端初始資料。
- 表單欄位由 `items[商品ID]=數量` 改為 `lines[i][menu_item_id|quantity|sugar|ice]`。
- 共用 Blade 元件：`<x-order.menu-picker>`（商品卡片）、`<x-order.hidden-lines>`（隱藏欄位）、`<x-order.script>`（Alpine `orderForm()`）。`menu/show`、`orders/edit`、`admin/users/proxy-order-form` 都改用這三個元件。
- `OrderItem::fullName()` 回傳「紅茶（半糖／少冰）」；我的訂單、排程明細、品項統計都改用它，統計會依甜度冰塊分開加總。
- 順帶修正：總金額為 0 時「確認訂餐」按鈕原本不會停用（`toFixed` 回傳字串與 0 比較），現在會停用。

---

## 更新紀錄 — 2026-12-15（點餐頁版面與模糊搜尋）

- 點餐、修改訂單、代訂頁面加寬（`max-w-6xl`），品項在 md 以上排成兩欄；飲料卡片點整張展開甜度冰塊，價格在右側。
- `<x-order.menu-picker>` 上方新增搜尋框（純前端，邏輯在 `<x-order.script>`）：
  - 品名「包含」＞「字序比對」（珍奶 → 珍珠奶茶）＞「錯一個字」（關鍵字 ≥ 3 字，鐵關音 → 鐵觀音）＞說明／分類包含。
  - 單一字只做包含比對；多個關鍵字以空白分隔、需全部符合；比對前做 NFKC 正規化（全形轉半形）與小寫。
  - 搜尋時隱藏分類標題，以 CSS `order` 依分數排序，符合的字以 `<mark>` 標示；只隱藏卡片，不影響已點品項。
- `OrderLineBuilder::formConfig()` 多回傳 `items`（id、name、description、category，依畫面順序）供搜尋使用。

## 更新紀錄 — 2026-12-16（錢包防重複、取消訂單、飲料限制、加價配料、數據統計）

### 錢包與訂單
- 所有餘額變動都經過 `App\Support\Wallet::adjust()`：必須在交易內呼叫，會 `lockForUpdate` 鎖住用戶列，餘額不足丟 `InsufficientBalanceException`。同時送出兩次、或管理者同時儲值，都不會算錯餘額。
- 訂餐表單送出後按鈕會鎖住（`submitting`），避免連點。
- 取消訂單：用戶可在截止前取消自己的訂單（代訂除外）；管理者在排程明細可隨時「取消並退款」。訂單狀態 `confirmed`/`cancelled`，退款記為錢包交易 `refund`。已取消的訂單不算進排程彙總、首頁與統計。

### 飲料甜度冰塊限制（`2026_12_16_000001`）
- `menu_items.sugar_options` / `ice_options`（JSON）：`null` = 全部可選、清單 = 只能選這些、`[]` = 店家固定（訂單記為「固定甜度」「固定冰塊」）。後台編輯飲料時可設定。

### 加價配料（`2026_12_16_000002`）
- 商品種類新增「加價配料」。配料不會單獨出現在菜單上，而是同餐廳每杯飲料展開後的加料選項。
- `order_items.toppings` 存下單當時的配料快照 `[{id,name,price}]`，`unit_price` 已含配料。同飲料、同甜度冰塊、同加料才會合併成一行。

### 數據統計（後台 → 數據統計，`/admin/stats`）
- 依用餐日與餐廳篩選；總覽與前期比較、每日趨勢（附表格檢視）、餐廳與品項排行、飲料偏好（不含店家固定的甜度冰塊）、下單星期與時段、消費排行、30 天未訂餐用戶、錢包進出與總餘額。
- 「匯出訂單明細 CSV」：UTF-8 BOM，Excel 可直接開啟。
- 彙總在 PHP 端計算（`App\Support\OrderStats`），測試用 SQLite、正式用 MariaDB 都能跑。

### 修正
- 編輯商品時切換種類（例如餐點改飲料）會因操作紀錄無法記錄 enum/陣列而 500，已修正。

---

## 學校單一登入（SSO，2026-12-23）

- 流程與 cyut-shorturl 相同：`/auth/cyut` → `auth2.cyut.edu.tw/cyApp/{CYUT_APP_NAME}` → `/auth/callback?token=…`
- `.env` 的 `CYUT_APP_NAME`、`CYUT_SSO_GUID` 都填了才啟用；啟用後關閉自行註冊，本地帳號仍可登入
- 只看**一級單位**（`Employees[].ColNo`）是否在 `CYUT_ALLOWED_UNITS`（預設 `AW0`）；二級單位（`DepNo`，如 AW4）不參與判斷。檢查在 `App\Support\CyutSso::authorize()`
- 例外名單：`sso_exceptions` 表，後台 `/admin/sso-exceptions`。停用的帳號即使在名單內也不能登入
- 學校帳號（`users.sso_account` 有值）與本地帳號**不合併**；學校帳號不能用密碼登入
- 被拒絕的登入會記在 log（帳號與單位代碼），GUID 與 token 不可寫入 log
