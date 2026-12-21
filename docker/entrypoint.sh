#!/bin/sh
# Rulează la fiecare pornire a containerului `app`, înainte de Apache.
set -e
cd /var/www/html

# Vercel and Railway supply PORT; Docker Compose uses Apache's default port.
PORT="${PORT:-80}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "PORT must be a numeric port." >&2
        exit 1
        ;;
esac
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 1. Cheia aplicației: din .env; dacă lipsește, se generează o dată și se păstrează în volumul storage
if [ -z "$APP_KEY" ]; then
    if [ ! -s storage/app/.app_key ]; then
        php artisan key:generate --show > storage/app/.app_key
    fi
    export APP_KEY="$(cat storage/app/.app_key)"
fi

# 2. Tabelele (MySQL e deja pornit: compose așteaptă healthcheck-ul lui)
php artisan migrate --force

# 3. Datele demonstrative se adaugă doar în mediul local, niciodată automat în producție
if [ "${APP_ENV:-production}" = "local" ]; then
    USERS="$(php artisan tinker --execute='echo App\Models\User::count();' | tail -n 1)"
    if [ "$USERS" = "0" ]; then
        php artisan db:seed --force
    fi
elif [ "${APP_ENV:-production}" = "production" ]; then
    CATEGORIES="$(php artisan tinker --execute='echo App\Models\Category::count();' | tail -n 1)"
    if [ "$CATEGORIES" = "0" ]; then
        php artisan db:seed --class=ShopCatalogSeeder --force
    fi
fi

# 4. Fișierele locale au nevoie de linkul public; obiectele S3/R2 sunt servite direct de bucket.
if [ "${PUBLIC_DISK_DRIVER:-local}" = "local" ]; then
    mkdir -p storage/app/public/products
    for image in database/seeders/images/*.jpg; do
        [ -f "storage/app/public/products/$(basename "$image")" ] || cp "$image" storage/app/public/products/
    done
    php artisan storage:link --force > /dev/null
fi
# fără config:cache: cu configurația în cache, testele rulate în container ar ignora phpunit.xml
php artisan optimize:clear > /dev/null
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
