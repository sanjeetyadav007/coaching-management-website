# SCHOOL OS — Dockerfile (Render)
# PHP 8.3 + Apache. Serves the Laravel app from public/.
# Migrations run on container startup (see docker/entrypoint.sh) with retries,
# because the TiDB Serverless cluster may need to wake up.
FROM php:8.3-apache

# System deps + PHP extensions Laravel needs (incl. pdo_mysql for TiDB/MySQL)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libpng-dev libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-install pdo_mysql mbstring zip intl bcmath gd \
    && apt-get install -y --no-install-recommends ca-certificates \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# App code (vendor/ and .env are NOT copied: .dockerignore excludes them)
COPY . .

# bootstrap/cache is gitignored, so create Laravel's writable directories
# before composer install: its post-autoload-dump step needs bootstrap/cache.
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

EXPOSE 80

CMD ["sh", "docker/entrypoint.sh"]
