FROM php:8.5-apache

# Install dependensi sistem & library untuk ekstensi PHP (MySQL, DomPDF GD, Zip, Intl, MBString, XML)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        xml \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Aktifkan modul Apache yang dibutuhkan Laravel & SecurityHeaders
RUN a2enmod rewrite headers

# Arahkan DocumentRoot Apache ke folder public/ Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n\tOptions Indexes FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

WORKDIR /var/www/html

# Salin Composer dari image resmi
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Salin seluruh source code project
COPY . /var/www/html

# Pastikan folder cache & storage ada sebelum composer install menjalankan artisan package:discover
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Siapkan script startup (hapus karakter CR jika berasal dari Windows)
COPY docker/start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

CMD ["/usr/local/bin/start.sh"]
