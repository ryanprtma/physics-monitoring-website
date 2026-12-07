#!/bin/sh
# Railway (dan platform PaaS lain) menyuntikkan $PORT; Apache default listen di 80.
set -e
if [ -n "${PORT:-}" ] && [ "$PORT" != "80" ]; then
  sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
  sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi
exec "$@"
