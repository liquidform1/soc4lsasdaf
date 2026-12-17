#!/bin/sh
set -e
# Hosts such as Render and Railway choose the port through $PORT.
sed -i "s/^Listen .*/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf
chown www-data:www-data /data

# Busy times: Apache starts at most as many PHP workers as fit in this server's memory. Extra visitors
# wait in line for a moment instead of running the server out of memory, which makes the host restart it.
# Each worker needs about 40 MB. WEB_WORKERS sets the number by hand.
mem=$(cat /sys/fs/cgroup/memory.max 2>/dev/null || cat /sys/fs/cgroup/memory/memory.limit_in_bytes 2>/dev/null || echo max)
case "$mem" in ''|*[!0-9]*) mb=1024 ;; *) mb=$((mem / 1048576)) ;; esac
if [ "$mb" -gt 65536 ]; then mb=1024; fi # "no limit"
case "${WEB_WORKERS:-}" in ''|*[!0-9]*) workers=$(( (mb - 160) / 40 )) ;; *) workers=$WEB_WORKERS ;; esac
if [ "$workers" -lt 4 ]; then workers=4; fi
if [ "$workers" -gt 64 ]; then workers=64; fi
cat > /etc/apache2/conf-enabled/zz-traffic.conf <<EOF
Timeout 30
KeepAlive On
KeepAliveTimeout 3
MaxKeepAliveRequests 200
ListenBacklog 1024
ServerTokens Prod
ServerSignature Off
<IfModule mpm_prefork_module>
  StartServers 2
  MinSpareServers 2
  MaxSpareServers $(( workers / 2 + 2 ))
  ServerLimit $workers
  MaxRequestWorkers $workers
  MaxConnectionsPerChild 1000
</IfModule>
EOF
if apache2ctl -t >/dev/null 2>&1; then
  echo "Web server: up to $workers PHP workers for ${mb} MB of memory"
else
  rm -f /etc/apache2/conf-enabled/zz-traffic.conf
  echo "Web server: traffic settings were not accepted, using the defaults"
fi

# Replaces the cron job: update orders and prices every 5 minutes.
(
  sleep 20 # catch up soon after a restart
  while true; do
    su -s /bin/sh www-data -c '/usr/local/bin/php /var/www/html/cron.php' || true
    sleep 300
  done
) &

exec apache2-foreground
