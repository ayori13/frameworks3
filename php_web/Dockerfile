# /home/ruslan/Загрузки/framework (2)/feamework/php_web/Dockerfile
FROM php:8.4-fpm-alpine

# Устанавливаем необходимые расширения PHP
RUN apk update && apk add \
    postgresql-dev \
    git \
    curl \
    unzip \
    libzip-dev \
    libpng-dev \
    jpeg-dev \
    g++

RUN docker-php-ext-install pdo pdo_pgsql zip gd

# Устанавливаем Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Устанавливаем рабочую директорию
WORKDIR /var/www/html

# Разрешаем запуск команд от имени пользователя, отличного от root (для безопасности и совместимости)
RUN adduser -D -u 1000 appuser
USER appuser
