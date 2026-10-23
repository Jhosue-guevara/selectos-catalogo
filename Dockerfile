# Aplicacion del inquilino Super Selectos: PHP con PDO sobre MySQL.
FROM php:8.3-apache

# El driver de MySQL no viene en la imagen base.
RUN docker-php-ext-install pdo pdo_mysql && a2enmod rewrite

# Apache escucha en el puerto que espera la plataforma.
ENV APACHE_DOCUMENT_ROOT=/var/www/html
COPY src/ /var/www/html/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
