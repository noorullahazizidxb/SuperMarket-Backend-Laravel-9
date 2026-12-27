# Local development image. For production put PHP-FPM behind nginx instead of `artisan serve`.
FROM php:8.6.1-cli
RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libicu-dev libonig-dev unzip git \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring gd zip bcmath intl \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2.11 /usr/bin/composer /usr/bin/composer
WORKDIR /app
RUN git config --system --add safe.directory /app
