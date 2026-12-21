# Imaginea aplicației PhoneBox: PHP 8.4 + Apache, cu interfața Vue deja construită.
# Se construiește în 3 etape, ca imaginea finală să nu conțină Node.js și node_modules.

# --- 1. baza: PHP, Apache și extensiile de care are nevoie Laravel ---
FROM php:8.4-apache AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip ca-certificates \
    && docker-php-ext-install pdo_mysql bcmath opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Apache servește doar folderul public/ (restul codului nu e accesibil din browser)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# --- 2. build: dependențele PHP și JS, apoi `npm run build` ---
FROM base AS build

# Node.js doar pentru build (Vite rulează și `php artisan wayfinder:generate`, deci avem nevoie de ambele)
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

# întâi doar fișierele cu dependențe: Docker refolosește pasul cât timp ele nu se schimbă
COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN composer dump-autoload --optimize \
    && npm run build \
    && rm -rf node_modules

# --- 3. imaginea finală ---
FROM base AS app

COPY --from=build /var/www/html /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# .env gol: setările vin din variabilele containerului (docker-compose.yml)
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && touch .env \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
