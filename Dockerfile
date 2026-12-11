# Aplicacion del inquilino Super Selectos: PHP con PDO sobre MySQL
# y eventos priorizados en RabbitMQ (php-amqplib).
FROM php:8.3-apache

# Drivers de MySQL y la extension sockets que exige php-amqplib.
RUN apt-get update \
 && apt-get install -y --no-install-recommends unzip \
 && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install pdo pdo_mysql sockets \
 && a2enmod rewrite \
 && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Las dependencias quedan fuera de la carpeta publica de Apache.
WORKDIR /var/www
COPY composer.json /var/www/
RUN composer install --no-dev --no-interaction --prefer-dist

ENV APACHE_DOCUMENT_ROOT=/var/www/html
COPY src/ /var/www/html/
# El consumidor tampoco queda expuesto por la web.
COPY worker/ /var/www/worker/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
