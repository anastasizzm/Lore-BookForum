FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --ignore-platform-req=ext-redis

COPY app ./app
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative


FROM php:8.5-fpm-alpine

RUN apk add --no-cache \
        postgresql-dev \
        libxml2-dev \
        oniguruma-dev \
        curl-dev \
        ca-certificates \
        $PHPIZE_DEPS \
    && docker-php-ext-install pdo pdo_pgsql pgsql simplexml curl mbstring fileinfo \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS \
    && rm -rf /tmp/pear

COPY docker/prod/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/prod/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY docker/prod/php/php.ini /usr/local/etc/php/conf.d/zz-prod.ini

WORKDIR /var/www/html

COPY --from=vendor /app/vendor /var/www/html/vendor
COPY . /var/www/html

RUN mkdir -p /var/tmp/php-uploads /var/www/html/storage/uploads /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/tmp/php-uploads /var/www/html/storage \
    && chmod 700 /var/tmp/php-uploads

USER www-data
