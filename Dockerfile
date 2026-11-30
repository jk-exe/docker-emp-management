FROM php:8.3-apache

RUN docker-php-ext-install pdo pdo_mysql bcmath sockets

RUN a2enmod rewrite

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY . /var/www/html

RUN composer install --no-interaction

COPY apache.conf /etc/apache2/sites-available/000-default.conf

EXPOSE 80