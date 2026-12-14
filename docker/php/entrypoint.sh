#!/bin/sh
set -e

if [ "$1" = "php-fpm" ]; then
    # 確保 storage volume 內的目錄存在且 www-data 可寫入
    mkdir -p storage/app/public storage/app/private \
             storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/logs
    chown -R www-data:www-data storage bootstrap/cache

    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        php artisan migrate --force
    fi

    # 依當下的環境變數重建 config、route、view、event 快取
    php artisan optimize
fi

exec "$@"
