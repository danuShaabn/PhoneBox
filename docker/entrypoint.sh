#!/bin/sh
# Rulează la fiecare pornire a containerului `app`, înainte de Apache.
set -e
cd /var/www/html

# 1. Cheia aplicației: din .env; dacă lipsește, se generează o dată și se păstrează în volumul storage
if [ -z "$APP_KEY" ]; then
    if [ ! -s storage/app/.app_key ]; then
        php artisan key:generate --show > storage/app/.app_key
    fi
    export APP_KEY="$(cat storage/app/.app_key)"
fi

# 2. Tabelele (MySQL e deja pornit: compose așteaptă healthcheck-ul lui)
php artisan migrate --force

# 3. Datele de test, doar dacă baza de date e goală
USERS="$(php artisan tinker --execute='echo App\Models\User::count();' | tail -n 1)"
if [ "$USERS" = "0" ]; then
    php artisan db:seed --force
fi

# 4. Pozele produselor din seeder, dacă lipsesc (de exemplu, baza de date exista deja, dar volumul e nou)
mkdir -p storage/app/public/products
for image in database/seeders/images/*.jpg; do
    [ -f "storage/app/public/products/$(basename "$image")" ] || cp "$image" storage/app/public/products/
done

# 5. Legătura public/storage (pozele produselor)
php artisan storage:link --force > /dev/null
# fără config:cache: cu configurația în cache, testele rulate în container ar ignora phpunit.xml
php artisan optimize:clear > /dev/null
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
