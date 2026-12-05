FROM php:8.0-apache

# Install required PHP extensions for MySQL PDO, GD, and Fileinfo
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mysqli gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Allow .htaccess overrides
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure writable runtime directories
RUN mkdir -p storage/logs storage/backups assets/uploads/branding assets/uploads/avatars \
    && chown -R www-data:www-data storage assets/uploads \
    && chmod -R 755 storage assets/uploads

# Render passes dynamic $PORT; configure Apache to listen on it at startup
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENV APP_ENV=production
EXPOSE 10000
ENTRYPOINT ["docker-entrypoint.sh"]
