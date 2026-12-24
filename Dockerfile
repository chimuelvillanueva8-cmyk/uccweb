FROM composer:2 AS composer-bin

FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip curl ca-certificates \
    && docker-php-ext-install intl mysqli pdo_mysql \
    && a2enmod rewrite headers expires \
    && sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
COPY . .
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
RUN mkdir -p writable/cache writable/logs writable/session writable/debugbar writable/uploads \
    public/uploads/announcements public/uploads/events public/uploads/pastors public/uploads/officers public/uploads/gallery public/uploads/churches \
    && chown -R www-data:www-data writable public/uploads \
    && find writable -type d -exec chmod 750 {} \; \
    && find public/uploads -type d -exec chmod 750 {} \;
EXPOSE 10000
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 CMD curl -fsS http://127.0.0.1:10000/ || exit 1
CMD ["apache2-foreground"]
