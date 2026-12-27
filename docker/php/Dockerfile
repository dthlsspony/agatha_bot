FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts \
    --ignore-platform-req=ext-intl || composer install --prefer-dist --no-interaction --no-progress --no-scripts
COPY backend/ .
# .dockerignore исключает backend/storage — создаем дерево storage для artisan
RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/framework/logs \
             storage/app/public storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-dev \
    && php artisan filament:assets

FROM php:8.4-fpm-alpine
RUN apk add --no-cache icu-dev libzip-dev zip oniguruma-dev postgresql-dev freetype-dev libjpeg-turbo-dev libpng-dev \
    && docker-php-ext-install pdo_pgsql intl mbstring zip gd opcache bcmath pcntl \
    && addgroup -g 1000 -S www-agatha && adduser -u 1000 -S -G www-agatha www-agatha
COPY --from=vendor /app /var/www
COPY docker/php/entrypoint.sh /entrypoint.sh
RUN sed -i 's/\r$//' /entrypoint.sh && chmod +x /entrypoint.sh \
    && chown -R www-agatha:www-agatha /var/www /entrypoint.sh
WORKDIR /var/www
USER www-agatha
EXPOSE 9000
ENTRYPOINT ["/entrypoint.sh"]
CMD ["php-fpm"]
