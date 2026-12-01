FROM php:8.2-cli-bookworm

# Dependances systeme pour compiler les extensions PHP et le pilote MongoDB.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        git \
        unzip \
        libonig-dev \
        libzip-dev \
        libxml2-dev \
        libsqlite3-dev \
        libssl-dev \
        libsasl2-dev \
        libcurl4-openssl-dev \
        zlib1g-dev; \
    docker-php-ext-install -j"$(nproc)" \
        mbstring \
        pcntl \
        zip \
        pdo_sqlite \
        dom \
        simplexml \
        xml \
        xmlreader \
        xmlwriter; \
    yes '' | pecl install mongodb; \
    docker-php-ext-enable mongodb; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

RUN composer install \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
    && mkdir -p storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8000

CMD ["sh", "-lc", "php artisan config:clear && php artisan serve --host=0.0.0.0 --port=8000"]
