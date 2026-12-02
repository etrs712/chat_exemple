FROM php:8.5.13-apache-trixie@sha256:256c25149bca6639f538ece3c5dda90684409227dec546b87ca174950569b8f1

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# install mysql pdo extension
RUN docker-php-ext-install pdo_mysql

COPY chat_php  /var/www/html

# change mysql server name (default is 127.0.0.1)
ENV DBSERVER=mysql
