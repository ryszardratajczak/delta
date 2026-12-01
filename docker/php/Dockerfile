FROM php:8.5-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        zip \
    # PCOV measures the test coverage (make test, make coverage); unlike Xdebug it does nothing else.
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && apt-get purge -y libzip-dev \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-delta.ini

WORKDIR /var/www/html

CMD ["php-fpm", "-F"]
