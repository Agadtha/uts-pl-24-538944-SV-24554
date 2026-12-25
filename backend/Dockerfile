FROM dunglas/frankenphp:1.4-php8.3-alpine AS base
RUN apk upgrade --no-cache \
 && install-php-extensions pdo_mysql intl

FROM base AS vendor
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN apk add --no-cache unzip
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts \
 && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && mkdir /writable \
 && mv storage /writable/storage \
 && mv bootstrap/cache /writable/cache

FROM base
WORKDIR /var/www/html
COPY --from=vendor /var/www/html ./
COPY --from=vendor --chown=www-data:www-data /writable/storage ./storage
COPY --from=vendor --chown=www-data:www-data /writable/cache ./bootstrap/cache
COPY Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
 && mkdir -p /data/caddy /config/caddy \
 && chown -R www-data:www-data /data /config
USER www-data
EXPOSE 8000
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]