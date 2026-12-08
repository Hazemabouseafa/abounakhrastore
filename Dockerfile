FROM wordpress:php8.3-apache

ARG WOOCOMMERCE_VERSION=11.3.1

RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
        less \
        mariadb-client \
        unzip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers expires \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Install WP-CLI
RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp

# Copy base WordPress core directly into /var/www/html so themes & plugins update cleanly on redeploy
# while only wp-content/uploads stays persisted on a Docker volume.
RUN cp -a /usr/src/wordpress/. /var/www/html/ \
    && rm -rf /var/www/html/wp-content/plugins/akismet /var/www/html/wp-content/plugins/hello.php \
    && curl -fsSL "https://downloads.wordpress.org/plugin/woocommerce.${WOOCOMMERCE_VERSION}.zip" -o /tmp/woocommerce.zip \
    && unzip -q /tmp/woocommerce.zip -d /var/www/html/wp-content/plugins/ \
    && rm -f /tmp/woocommerce.zip

COPY docker/php-custom.ini /usr/local/etc/php/conf.d/abou-nakhra.ini
COPY app/.htaccess /var/www/html/.htaccess
COPY docker/wp-config-coolify.php /var/www/html/wp-config.php
COPY app/wp-content/themes/abou-nakhra /var/www/html/wp-content/themes/abou-nakhra
COPY app/wp-content/plugins/abou-nakhra-core /var/www/html/wp-content/plugins/abou-nakhra-core
COPY app/wp-content/uploads/abou-nakhra-samples /usr/src/abou-nakhra/uploads-samples
COPY data/sample-testing-catalog.csv /var/www/data/sample-testing-catalog.csv
COPY scripts/bootstrap-store.php /var/www/scripts/bootstrap-store.php
COPY docker/entrypoint-abou-nakhra.sh /usr/local/bin/entrypoint-abou-nakhra.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint-abou-nakhra.sh \
    && chmod +x /usr/local/bin/entrypoint-abou-nakhra.sh \
    && mkdir -p /var/www/html/wp-content/uploads /var/www/data \
    && chown -R www-data:www-data /var/www/html /var/www/data

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint-abou-nakhra.sh"]
