FROM php:8.4-fpm-alpine
RUN apk upgrade --no-cache
RUN apk add --no-cache postgresql-dev libzip-dev icu-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_pgsql pcntl bcmath intl zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ARG UID=1000
ARG GID=1000
RUN addgroup -g ${GID} app && adduser -D -u ${UID} -G app app

WORKDIR /var/www/html
RUN mkdir -p /var/www/html/vendor && chown app:app /var/www/html /var/www/html/vendor
USER app