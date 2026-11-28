FROM php:8.3-fpm-alpine

RUN apk add --no-cache oniguruma-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && docker-php-ext-enable opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json ./

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-scripts

COPY . .

RUN mkdir -p var/cache var/log \
    && chown -R www-data:www-data var

EXPOSE 9000

CMD ["php-fpm"]