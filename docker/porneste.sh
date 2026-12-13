#!/bin/sh
# Запуск контейнера: ключ, порт, свежая демо-база, кэш конфигурации, Apache.
set -e
cd /var/www/html

# Ключ шифрования: из настроек хостинга, иначе новый при каждом запуске (сессии всё равно демо).
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    export APP_KEY
fi
# Render сам сообщает внешний адрес сайта.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Каждый запуск начинается с чистых демо-данных: 14.12.2026.
rm -f database/database.sqlite
touch database/database.sqlite
php artisan migrate:fresh --seed --force
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache database

# Сайт больше не засыпает (см. .github/workflows/treaz.yml), поэтому демо-данные сбрасываются каждую ночь в 03:00 UTC.
(
    while true; do
        sleep $(( $(date -u -d 'tomorrow 03:00' +%s) - $(date -u +%s) ))
        su -s /bin/sh www-data -c 'php artisan migrate:fresh --seed --force' || true
    done
) &

exec apache2-foreground
