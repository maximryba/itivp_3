# Используем официальный образ PHP с Apache
FROM php:8.1-apache

# Устанавливаем системные зависимости
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd \
    && docker-php-ext-install pdo pdo_mysql zip

# Включаем mod_rewrite для Apache
RUN a2enmod rewrite headers

# Копируем конфигурацию Apache
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Копируем исходный код
COPY src/ /var/www/html/

# Устанавливаем права
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Создаем директорию для логов
RUN mkdir /var/log/php && chown www-data:www-data /var/log/php

# Устанавливаем рабочую директорию
WORKDIR /var/www/html

# Открываем порт
EXPOSE 80

CMD ["apache2-foreground"]