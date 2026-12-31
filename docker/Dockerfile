FROM php:8.3-apache

# System dependencies for PHP extensions (intl, mbstring, gd) and healthcheck
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
        libicu-dev \
        libonig-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mysqli \
        mbstring \
        intl \
        fileinfo \
        gd \
        opcache \
    && php -r 'foreach (["pdo","pdo_mysql","mysqli","mbstring","intl","fileinfo","gd","Zend OPcache"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing extension: $ext\n"); exit(1); } }' \
    && a2enmod rewrite headers \
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork \
    && rm -rf /var/lib/apt/lists/*

# Apache and PHP production configuration
COPY docker/apache-config.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.prod.ini /usr/local/etc/php/conf.d/99-bfc-prod.ini

WORKDIR /var/www/html

# Self-contained application code (filtered via .dockerignore)
COPY . /var/www/html

# Ensure writable uploads directory owned by Apache user
RUN mkdir -p /var/www/html/public/uploads \
    && chown -R www-data:www-data /var/www/html/public/uploads \
    && chmod 755 /var/www/html/public/uploads

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -fsS http://localhost/health.php || exit 1

CMD ["bash", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* && a2enmod mpm_prefork >/dev/null 2>&1 || true; exec apache2-foreground"]
