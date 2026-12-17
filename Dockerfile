FROM php:8.3-apache

# pdo_sqlite and curl are already part of this image.
RUN a2enmod rewrite headers \
 && { docker-php-ext-enable opcache || true; } \
 && echo 'Alias /.well-known/cryptapi-verification.txt /var/www/html/crypto-verify.php' > /etc/apache2/conf-enabled/cryptapi.conf
COPY . /var/www/html/
COPY docker/start.sh /usr/local/bin/start-panel
RUN rm -rf /var/www/html/docker /var/www/html/tools \
 && sed -i 's/\r$//' /usr/local/bin/start-panel \
 && chmod +x /usr/local/bin/start-panel \
 && mkdir -p /data && chown www-data:www-data /data

ENV DB_PATH=/data/panel.sqlite PORT=80
EXPOSE 80
CMD ["start-panel"]
