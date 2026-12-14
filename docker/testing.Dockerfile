ARG PHP_VERSION=8.5

FROM php:${PHP_VERSION}-cli

RUN apt-get update \
    && apt-get install -y \
        git \
        unzip \
        libzip-dev \
        libsqlite3-dev \
    && docker-php-ext-install \
        bcmath \
        pdo_sqlite \
        zip \
    && rm -rf /var/lib/apt/lists/*

RUN if ! php -r 'exit(extension_loaded("mbstring") ? 0 : 1);'; then \
        apt-get update \
            && apt-get install -y libonig-dev \
            && docker-php-ext-install mbstring \
            && rm -rf /var/lib/apt/lists/*; \
    fi

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app
