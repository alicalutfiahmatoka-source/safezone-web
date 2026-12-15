#!/bin/sh
# Keep exactly one MPM (prefork, required by mod_php) and bind Apache to $PORT.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod mpm_prefork >/dev/null
echo "MPM modules enabled: $(ls /etc/apache2/mods-enabled | grep mpm | tr '\n' ' ')"
P="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${P}/;" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${P}>/" /etc/apache2/sites-enabled/000-default.conf
php /var/www/html/docker-import.php
exec apache2-foreground
