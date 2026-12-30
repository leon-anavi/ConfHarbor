# AI-Generated: Uses OpenCode (Claude)
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libicu-dev unzip zip git \
 && docker-php-ext-install pdo_mysql zip intl opcache \
 && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/confharbor.ini
ENV COMPOSER_HOME=/tmp/composer
WORKDIR /srv/confharbor
