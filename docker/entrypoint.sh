#!/bin/sh
# Railway (dan platform PaaS lain) menyuntikkan $PORT; Apache default listen di 80.
set -e

# mod_php hanya jalan dengan mpm_prefork. Di Railway, mpm_event bisa ikut aktif saat runtime
# (configtest saat build lolos, start gagal: "AH00534: More than one MPM loaded"), jadi
# dipastikan ulang di sini, tepat sebelum Apache start.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
for f in mpm_prefork.load mpm_prefork.conf; do
  [ -e "/etc/apache2/mods-enabled/$f" ] || ln -s "../mods-available/$f" "/etc/apache2/mods-enabled/$f"
done

if [ -n "${PORT:-}" ] && [ "$PORT" != "80" ]; then
  sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
  sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi
exec "$@"
