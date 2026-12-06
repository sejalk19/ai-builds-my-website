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
    && for module in mpm_event mpm_worker; do a2dismod "$module" >/dev/null 2>&1 || true; done \
    && find /etc/apache2 \( -type f -o -type l \) \( -name 'mpm_event.load' -o -name 'mpm_event.conf' -o -name 'mpm_worker.load' -o -name 'mpm_worker.conf' \) -delete \
    && find /usr/lib/apache2/modules -type f \( -name 'mod_mpm_event.so' -o -name 'mod_mpm_worker.so' \) -delete \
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
    && enabled_mpms="$(find /etc/apache2/mods-enabled -maxdepth 1 \( -type f -o -type l \) \( -name 'mpm_*.load' -o -name 'mpm_*.conf' \) -printf '%f\n' | sed -E 's/\.(load|conf)$//' | sort -u)" \
    && test "$enabled_mpms" = "mpm_prefork" \
    && active_mpm_directives="$(grep -RhsE '^[[:space:]]*LoadModule[[:space:]]+mpm_(prefork|event|worker)_module([[:space:]]|$)' /etc/apache2/apache2.conf /etc/apache2/ports.conf /etc/apache2/mods-enabled /etc/apache2/conf-enabled /etc/apache2/sites-enabled 2>/dev/null || true)" \
    && test "$(printf '%s\n' "$active_mpm_directives" | awk 'NF { count++ } END { print count+0 }')" -eq 1 \
    && printf '%s\n' "$active_mpm_directives" | grep -Eq '^[[:space:]]*LoadModule[[:space:]]+mpm_prefork_module([[:space:]]|$)' \
    && printf 'Active Apache MPM directive: %s\n' "$active_mpm_directives" \
    && loaded_mpms="$(apache2ctl -M 2>&1 | awk '$1 ~ /^mpm_(prefork|event|worker)_module$/ { print $1 }')" \
    && test "$loaded_mpms" = "mpm_prefork_module" \
    && printf 'Verified exactly one Apache MPM is loaded: %s\n' "$loaded_mpms" \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod +x docker/entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8080
ENTRYPOINT ["/bin/sh", "/var/www/html/docker/entrypoint.sh"]
