FROM php:8.5.3-apache-trixie

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# install mysql pdo extension
RUN docker-php-ext-install pdo_mysql

COPY chat_php  /var/www/html

# change mysql server name (default is 127.0.0.1)
ENV DBSERVER=mysql
