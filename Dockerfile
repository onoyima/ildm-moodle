FROM composer:2 AS source
WORKDIR /src
RUN git clone --depth 1 --branch v5.3.0 https://github.com/moodle/moodle.git . \
    && composer install --no-dev --no-scripts --no-interaction --prefer-dist --classmap-authoritative --ignore-platform-reqs

FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libfreetype6-dev \
    libicu-dev \
    libjpeg62-turbo-dev \
    libonig-dev \
    libpng-dev \
    libxml2-dev \
    libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 bcmath exif gd intl mbstring mysqli pdo_mysql soap zip \
    && rm -rf /var/lib/apt/lists/*
RUN printf 'memory_limit=256M\nmax_input_vars=5000\nupload_max_filesize=64M\npost_max_size=64M\n' > /usr/local/etc/php/conf.d/zz-ildm.ini
RUN sed -ri -e 's!/var/www/html!/var/www/html/public!g' \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/conf-available/*.conf \
    /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY --from=source /src/ /var/www/html/
COPY public/local/ildm /var/www/html/public/local/ildm
COPY public/theme/ildm /var/www/html/public/theme/ildm
COPY public/mod/customcert /var/www/html/public/mod/customcert
COPY public/mod/attendance /var/www/html/public/mod/attendance
COPY public/mod/checkin /var/www/html/public/mod/checkin
COPY public/blocks/configurable_reports /var/www/html/public/blocks/configurable_reports
COPY docker/config.php /var/www/html/config.php
RUN chown -R www-data:www-data /var/www/html \
    && mkdir -p /var/www/moodledata \
    && chown www-data:www-data /var/www/moodledata
EXPOSE 80
