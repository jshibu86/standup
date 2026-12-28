FROM php:8.4-cli
RUN apt-get update && apt-get install -y git unzip libzip-dev libpng-dev libjpeg-dev libwebp-dev libfreetype-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install pdo_mysql pcntl zip gd \
 && pecl install redis && docker-php-ext-enable redis
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
WORKDIR /app