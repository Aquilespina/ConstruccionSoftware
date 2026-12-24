#!/usr/bin/env bash
# Sirve el paquete con Apache y comprueba rutas públicas y privadas. Uso: probar-apache.sh <carpeta>
set -eo pipefail
cp -r "$1" /tmp/sitio
mkdir -p /tmp/sitio/storage/framework/{cache/data,sessions,views} /tmp/sitio/storage/logs
echo secreto > /tmp/sitio/.env.copia
chmod -R a+rwX /tmp/sitio
docker run -d --name sitio -p 8080:80 -v /tmp/sitio:/var/www/html -e SESSION_DRIVER=file -e CACHE_STORE=file \
  -e APP_KEY="base64:$(openssl rand -base64 32)" php:8.3-apache \
  sh -c 'docker-php-ext-install pdo_mysql >/dev/null && a2enmod rewrite >/dev/null && exec apache2-foreground'
for i in $(seq 1 60); do curl -fs localhost:8080/up >/dev/null && break; sleep 2; done
comprobar() {
  codigo=$(curl -s -o /dev/null -w '%{http_code}' -H 'Accept: application/json' "localhost:8080$1")
  echo "$1 -> $codigo"
  [ "$codigo" = "$2" ] || { docker logs sitio | tail -40; tail -40 /tmp/sitio/storage/logs/*.log; exit 1; }
}
comprobar /up 200
comprobar /login 200
comprobar /css/shell.css 200
comprobar /api/recetas 401
comprobar /admin/citas 401
comprobar /login/ 301
for privado in /.env.copia /composer.json /config/database.php /resources/views/auth/login.blade.php /vendor/autoload.php; do
  comprobar "$privado" 404
done
