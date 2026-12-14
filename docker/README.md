# Docker 部署說明

整套系統由三個容器組成：

| 服務 | 映像檔 | 用途 |
|---|---|---|
| `web` | nginx 1.28 | 對外提供 HTTP/HTTPS、靜態檔與上傳圖片 |
| `app` | PHP 8.5-FPM | 執行 Laravel |
| `db` | MariaDB 11.8 | 資料庫 |

資料存放在兩個 Docker volume，重建容器不會遺失：

- `order-system_db-data`：資料庫
- `order-system_storage`：`storage/` 目錄（上傳的餐廳與菜單圖片、日誌）

設定檔：`Dockerfile`、`compose.yaml`、`docker/`。Laravel 和 Docker Compose 共用專案根目錄的 `.env`。

---

## 一、在新主機上部署

需要先安裝 Docker Engine 與 Docker Compose v2。

```bash
git clone https://github.com/a094789/order-system.git
cd order-system
cp .env.example .env
```

編輯 `.env`，至少修改以下項目：

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://你的網域
APP_LOCALE=zh_TW

DB_CONNECTION=mysql
DB_DATABASE=order_system
DB_USERNAME=order
DB_PASSWORD=請改成強密碼
DB_ROOT_PASSWORD=請改成另一組強密碼
```

產生 `APP_KEY`。如果是從舊主機搬過來，**要沿用舊主機 `.env` 裡的 `APP_KEY`**，否則加密過的資料會無法解密。

```bash
docker compose run --rm --no-deps app php artisan key:generate --show
```

把輸出的值填進 `.env` 的 `APP_KEY=`。

放入 SSL 憑證，檔名固定為 `server.crt` 與 `server.key`：

```bash
mkdir -p docker/nginx/certs
cp /path/to/your.crt docker/nginx/certs/server.crt
cp /path/to/your.key docker/nginx/certs/server.key
```

如果只是要測試，可以先產生自簽憑證：

```bash
openssl req -x509 -nodes -newkey rsa:2048 -days 365 -subj "/CN=localhost" -keyout docker/nginx/certs/server.key -out docker/nginx/certs/server.crt
```

建置並啟動：

```bash
docker compose up -d --build
```

全新的空資料庫需要先建立資料表；資料要從舊主機搬過來的話，跳過這步，改做第二節：

```bash
docker compose exec app php artisan migrate --force
```

---

## 二、從目前的主機搬移資料

### 1. 在舊主機匯出資料庫與上傳檔案

```bash
mysqldump --single-transaction --routines --triggers -u 舊帳號 -p laravel_db > order-system.sql
tar -czf storage-public.tgz -C /var/www/order-system/storage/app public
```

把這兩個檔案複製到新主機的專案目錄。

### 2. 在新主機匯入

先依第一節完成到 `docker compose up -d --build`，然後：

```bash
docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < order-system.sql
```

```bash
docker compose cp storage-public.tgz app:/tmp/storage-public.tgz
```

```bash
docker compose exec app sh -c 'tar -xzf /tmp/storage-public.tgz -C storage/app && chown -R www-data:www-data storage/app/public && rm /tmp/storage-public.tgz'
```

```bash
docker compose exec app php artisan migrate --force
```

最後一步只會執行舊資料庫還沒跑過的 migration，正常情況下會顯示 `Nothing to migrate`。

---

## 三、更新版本

```bash
git pull
docker compose up -d --build
docker compose exec app php artisan migrate --force
```

也可以在 `.env` 設定 `RUN_MIGRATIONS=true`，讓 `app` 容器每次啟動時自動執行 migration。

---

## 四、日常維護

查看日誌：

```bash
docker compose logs -f app web
```

```bash
docker compose exec app sh -c 'tail -f storage/logs/*.log'
```

執行 artisan 指令：

```bash
docker compose exec app php artisan tinker
```

備份資料庫：

```bash
docker compose exec -T db sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > backup-$(date +%F).sql
```

備份上傳檔案：

```bash
docker compose exec -T app tar -czf - -C storage/app public > storage-public-$(date +%F).tgz
```

---

## 五、執行測試

測試在獨立的映像檔裡執行（含開發套件與 SQLite），不需要啟動整套服務：

```bash
docker build --target test -t order-system-test . && docker run --rm order-system-test
```

---

## 調整對外的埠

預設使用 80 與 443。如果主機上這兩個埠已經被占用，在 `.env` 設定：

```dotenv
HTTP_PORT=8081
HTTPS_PORT=8443
```
