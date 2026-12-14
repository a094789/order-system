# syntax=docker/dockerfile:1

# ------------------------------------------------------------
# base：PHP-FPM 與專案需要的擴充套件
# ------------------------------------------------------------
FROM php:8.5-fpm-trixie AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath exif gd intl opcache pcntl pdo_mysql redis zip

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

# ------------------------------------------------------------
# vendor：只安裝正式環境的 Composer 套件
# ------------------------------------------------------------
FROM base AS vendor

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction

# ------------------------------------------------------------
# assets：用 Vite 建置前端資源
# ------------------------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
# app.css 會引入 Flux 的樣式，並掃描 Flux 與框架分頁的模板
COPY --from=vendor /var/www/html/vendor/livewire/flux ./vendor/livewire/flux
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
     ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

# ------------------------------------------------------------
# app：正式環境的 PHP-FPM 映像檔
# ------------------------------------------------------------
FROM base AS app

COPY --from=vendor --chown=www-data:www-data /var/www/html /var/www/html
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN rm -f public/storage && ln -s /var/www/html/storage/app/public public/storage

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ------------------------------------------------------------
# web：Nginx，提供靜態檔案並把 PHP 請求轉給 app
# ------------------------------------------------------------
FROM nginx:1.28-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

# ------------------------------------------------------------
# test：含開發套件，用來跑 PHPUnit（使用 SQLite 記憶體資料庫）
# ------------------------------------------------------------
FROM base AS test

COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-interaction \
 && cp .env.example .env \
 && php artisan key:generate --ansi

CMD ["php", "artisan", "test"]
