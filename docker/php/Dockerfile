FROM php:8.4-apache

# Extensions needed by CodeIgniter 4, PhpSpreadsheet and the QR code library
RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev \
        libfreetype6-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" intl mysqli gd zip \
    && rm -rf /var/lib/apt/lists/*

# Point the document root at public/ and enable mod_rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --chmod=755 entrypoint.sh /usr/local/bin/tiketin-entrypoint
WORKDIR /var/www/html
ENTRYPOINT ["tiketin-entrypoint"]
CMD ["apache2-foreground"]
