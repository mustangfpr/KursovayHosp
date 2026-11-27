FROM php:8.4-apache
RUN docker-php-ext-install mysqli && a2enmod rewrite
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html
COPY . .
