FROM php:8.5.13-apache-trixie@sha256:0a785eab8b7eb4836f9c6093771c8ea15ff8ba7269444f3da70a1d33d15fe664

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# install mysql pdo extension
RUN docker-php-ext-install pdo_mysql

COPY chat_php  /var/www/html

# change mysql server name (default is 127.0.0.1)
ENV DBSERVER=mysql
