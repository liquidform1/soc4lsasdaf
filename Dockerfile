FROM php:8.3-apache

# pdo_sqlite and curl are already part of this image.
RUN a2enmod rewrite headers \
 && { docker-php-ext-enable opcache || true; } \
 && echo 'Alias /.well-known/cryptapi-verification.txt /var/www/html/crypto-verify.php' > /etc/apache2/conf-enabled/cryptapi.conf
# PHP: keep compiled code in memory, and don't let one request use too much.
RUN printf '%s\n' 'opcache.enable=1' 'opcache.memory_consumption=64' 'opcache.max_accelerated_files=4000' \
      'opcache.validate_timestamps=0' 'realpath_cache_ttl=600' 'memory_limit=128M' 'max_execution_time=60' 'expose_php=Off' \
      > /usr/local/etc/php/conf.d/zz-boostpanel.ini
COPY . /var/www/html/
COPY docker/start.sh /usr/local/bin/start-panel
RUN rm -rf /var/www/html/docker /var/www/html/tools \
 && sed -i 's/\r$//' /usr/local/bin/start-panel \
 && chmod +x /usr/local/bin/start-panel \
 && mkdir -p /data && chown www-data:www-data /data

ENV DB_PATH=/data/panel.sqlite PORT=80
EXPOSE 80
CMD ["start-panel"]
