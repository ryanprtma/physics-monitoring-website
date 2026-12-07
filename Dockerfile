FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql pcntl \
    && apt-get purge -y --auto-remove libpq-dev \
    && apt-get install -y --no-install-recommends libpq5 \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && echo "date.timezone=Asia/Jakarta" > /usr/local/etc/php/conf.d/timezone.ini

COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
COPY --chown=www-data:www-data . /var/www/html/

EXPOSE 80
# Image yang sama dipakai untuk web (default) dan worker (php worker/scheduler.php).
ENTRYPOINT ["app-entrypoint", "docker-php-entrypoint"]
CMD ["apache2-foreground"]
