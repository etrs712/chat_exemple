FROM php:8.5.12-apache-trixie@sha256:4cc63b3d4e05c40da73e7af5d39364ca2678ac07208919497bda3bbab975be95

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# install mysql pdo extension
RUN docker-php-ext-install pdo_mysql

COPY chat_php  /var/www/html

# change mysql server name (default is 127.0.0.1)
ENV DBSERVER=mysql
