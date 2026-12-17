FROM php:8.4-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        libpq-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" bcmath pcntl pdo_pgsql opcache zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
COPY packages/afree-base/composer.json packages/afree-base/composer.json
COPY modules/afree_catalog/composer.json modules/afree_catalog/composer.json
COPY modules/afree_crm/composer.json modules/afree_crm/composer.json
COPY modules/afree_demo/composer.json modules/afree_demo/composer.json
COPY modules/afree_hr/composer.json modules/afree_hr/composer.json
COPY modules/afree_sales/composer.json modules/afree_sales/composer.json
COPY modules/afree_billing/composer.json modules/afree_billing/composer.json
COPY modules/afree_purchase/composer.json modules/afree_purchase/composer.json
COPY modules/afree_inventory/composer.json modules/afree_inventory/composer.json
COPY modules/afree_org/composer.json modules/afree_org/composer.json
COPY modules/afree_partners/composer.json modules/afree_partners/composer.json
COPY modules/afree_reporting/composer.json modules/afree_reporting/composer.json
COPY modules/afree_service/composer.json modules/afree_service/composer.json
COPY modules/afree_ui_test/composer.json modules/afree_ui_test/composer.json
COPY modules/afree_billing/composer.json modules/afree_billing/composer.json
COPY modules/afree_purchase/composer.json modules/afree_purchase/composer.json
COPY modules/afree_sales/composer.json modules/afree_sales/composer.json
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/php/entrypoint.sh /usr/local/bin/afree-entrypoint
RUN chmod +x /usr/local/bin/afree-entrypoint

ENTRYPOINT ["afree-entrypoint"]
CMD ["php-fpm"]
