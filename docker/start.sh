#!/bin/sh
set -e
# Hosts such as Render and Railway choose the port through $PORT.
sed -i "s/^Listen .*/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf
chown www-data:www-data /data

# Replaces the cron job: update orders and prices every 5 minutes.
(
  sleep 20 # catch up soon after a restart
  while true; do
    su -s /bin/sh www-data -c '/usr/local/bin/php /var/www/html/cron.php' || true
    sleep 300
  done
) &

exec apache2-foreground
