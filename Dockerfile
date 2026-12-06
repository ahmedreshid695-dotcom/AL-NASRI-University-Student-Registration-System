FROM php:8.0-apache

ENV DEBIAN_FRONTEND=noninteractive \
    APP_ENV=production

# Install PHP extensions without apt-get
RUN docker-php-ext-install -j$(nproc) pdo_mysql mysqli \
    && a2enmod rewrite headers

# Enable .htaccess overrides
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

# Copy application
COPY . /var/www/html/

# Create writable application directories
RUN mkdir -p \
    storage/logs \
    storage/backups \
    assets/uploads/branding \
    assets/uploads/avatars \
    && chown -R www-data:www-data storage assets/uploads \
    && chmod -R 755 storage assets/uploads

# Configure Render entrypoint
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["docker-entrypoint.sh"]
