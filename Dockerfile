# Portfolio Manager — PHP 8.2 + Apache
# Local:  docker build -t portfolio-crud . && docker run -p 8080:80 portfolio-crud
# Render: deployed from this Dockerfile; PORT is injected by the platform.

FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql mysqli \
    && docker-php-ext-enable pdo_mysql mysqli \
    && a2enmod rewrite headers

# Explicit virtual host instead of rewriting the stock one: only public/ is served.
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html \
    && chmod +x /var/www/html/docker/entrypoint.sh

# Keep PHP errors out of HTTP responses on a public host.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

EXPOSE 80
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
