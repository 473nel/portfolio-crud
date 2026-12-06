# Portfolio Manager — PHP 8.2 + Apache
# Local:  docker build -t portfolio-crud . && docker run -p 8080:80 portfolio-crud
# Render: deployed from this Dockerfile, PORT injected by the platform.

FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql mysqli \
    && docker-php-ext-enable pdo_mysql mysqli \
    && a2enmod rewrite

# Serve only public/ — lib/, db/ and config.php stay outside the document root.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html \
    && chmod +x /var/www/html/docker/entrypoint.sh

# Keep PHP errors out of HTTP responses on a public host.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

EXPOSE 80
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
