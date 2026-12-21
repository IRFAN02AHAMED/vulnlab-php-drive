FROM php:7.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
ENV COMPOSER_NO_SECURITY_BLOCKING=1
WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-dev --no-interaction --no-progress
COPY . .
RUN chown -R www-data:www-data public/uploads data
EXPOSE 80
