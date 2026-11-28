# Stage 1: Build frontend assets dengan Vite
FROM node:18-alpine AS node-builder
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY resources/ resources/
COPY vite.config.js tailwind.config.js postcss.config.js ./
RUN npm run build

# Stage 2: PHP & Apache
FROM php:8.2-apache

# Update dan install dependencies sistem yang dibutuhkan untuk Laravel, DomPDF, & Excel
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libsqlite3-dev \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd zip opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Konfigurasi Apache Document Root ke folder public Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Salin file composer terlebih dahulu untuk memanfaatkan Docker cache
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Salin seluruh kode proyek
COPY . .

# Generate classmap autoloading production
RUN composer dump-autoload --optimize --no-dev

# Salin hasil build Vite dari stage 1 ke folder public/build
COPY --from=node-builder /app/public/build /var/www/html/public/build

# Buat folder untuk SQLite database
RUN mkdir -p /var/www/html/database

# Atur hak akses permission untuk folder storage, cache, dan database
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database \
    && chmod +x /var/www/html/docker-entrypoint.sh

# Expose port (Render akan menggunakan PORT dinamis)
EXPOSE 80 10000

# Jalankan entrypoint script
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
