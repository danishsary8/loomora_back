FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --no-dev --optimize

FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libgmp-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql opcache gmp \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV PORT=10000
EXPOSE 10000

RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
      /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache/loomora-logging.conf /etc/apache2/conf-available/loomora-logging.conf
RUN a2disconf other-vhosts-access-log \
    && a2enconf loomora-logging

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/loomora-entrypoint

RUN chmod +x /usr/local/bin/loomora-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["loomora-entrypoint"]
CMD ["apache2-foreground"]
