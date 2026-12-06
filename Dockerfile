FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd mbstring opcache pdo_mysql \
    && (a2dismod mpm_event || true) \
    && (a2dismod mpm_worker || true) \
    && a2enmod mpm_prefork \
    && a2enmod headers rewrite \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && sed -ri 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        '<Directory ${APACHE_DOCUMENT_ROOT}>' \
        '    Options FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '    DirectoryIndex index.php' \
        '    FallbackResource /index.php' \
        '</Directory>' \
        'ServerName localhost' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && loaded_mpms="$(apache2ctl -M 2>&1 | awk '$1 ~ /^mpm_(prefork|event|worker)_module$/ { print $1 }')" \
    && test "$loaded_mpms" = "mpm_prefork_module" \
    && printf 'Verified exactly one Apache MPM is loaded: %s\n' "$loaded_mpms" \
    && rm -rf /var/lib/apt/lists/*

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/uploads.ini $PHP_INI_DIR/conf.d/zz-uploads.ini
RUN php -r '$expected = ["upload_max_filesize" => "10M", "post_max_size" => "300M", "max_file_uploads" => "30", "memory_limit" => "256M"]; foreach ($expected as $key => $value) { if (ini_get($key) !== $value) { fwrite(STDERR, "Unexpected PHP setting: $key\n"); exit(1); } } if (filter_var(ini_get("display_errors"), FILTER_VALIDATE_BOOLEAN)) { fwrite(STDERR, "display_errors must be off\n"); exit(1); }'

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod +x docker/entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8080
ENTRYPOINT ["/bin/sh", "/var/www/html/docker/entrypoint.sh"]
