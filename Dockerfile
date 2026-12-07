# syntax=docker/dockerfile:1
# threestack — all-in-one image for Render (Apache + PHP + MariaDB)
FROM php:8.2-apache

# PHP extensions + MariaDB server (Render has no managed MySQL, so the DB
# runs inside the container; set DB_HOST to an external host to skip it).
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        mariadb-server \
        libpng-dev libjpeg62-turbo-dev libwebp-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql mysqli gd \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/*

# Let /uploads/.htaccess disable script execution (AllowOverride).
RUN sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' \
        /etc/apache2/apache2.conf \
 && echo 'ServerName 127.0.0.1' >> /etc/apache2/apache2.conf \
 && printf '%s\n' '<IfModule mpm_prefork_module>' \
        '    StartServers 2' '    MinSpareServers 2' '    MaxSpareServers 5' \
        '    MaxRequestWorkers 10' '    MaxConnectionsPerChild 500' \
        '</IfModule>' > /etc/apache2/conf-available/mpm-tuning.conf \
 && a2enconf mpm-tuning

# PHP runtime limits (admin uploads multiple 6MB images at once).
RUN { \
      echo 'display_errors=Off'; \
      echo 'log_errors=On'; \
      echo 'upload_max_filesize=32M'; \
      echo 'post_max_size=64M'; \
      echo 'memory_limit=256M'; \
    } > /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
COPY . /var/www/html

# Writable dirs + normalize entrypoint line endings / permissions.
RUN chown -R www-data:www-data /var/www/html/uploads /var/www/html/database \
 && sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
 && chmod +x /var/www/html/docker-entrypoint.sh

# Defaults; override any of these in the Render dashboard if needed.
ENV DB_HOST=127.0.0.1 \
    DB_PORT=3306 \
    DB_NAME=aurea_estates \
    DB_USER=aurea \
    DB_PASS=aurea_secret

EXPOSE 80
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
