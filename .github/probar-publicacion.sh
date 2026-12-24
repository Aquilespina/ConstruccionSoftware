#!/usr/bin/env bash
# Prueba publicar-ftp.sh contra un servidor FTP local
set -euo pipefail
aqui=$(dirname "$(realpath "$0")"); t=$(mktemp -d); mkdir -p "$t/web" "$t/sitio/app/con espacio" "$t/sitio/vendor"
pip install -q pyftpdlib 2>/dev/null || pip install -q --break-system-packages pyftpdlib
python3 -m pyftpdlib -p 2121 -w -d "$t/web" -u prueba -P prueba >/dev/null 2>&1 &
trap 'kill $!' EXIT; sleep 2
export FTP_USERNAME=prueba LFTP_PASSWORD=prueba FTP_TLS=no FTP_VERIFICAR=no
publicar() { "$aqui/publicar-ftp.sh" "$t/sitio" localhost:2121 /; }
for i in $(seq 1 620); do echo "$i" > "$t/sitio/vendor/$i.txt"; done
echo uno > "$t/sitio/app/con espacio/a.php"; echo x > "$t/sitio/viejo.php"; echo h > "$t/sitio/.htaccess"
echo secreto > "$t/web/.env"; mkdir "$t/web/storage"; echo log > "$t/web/storage/l.log"
publicar; diff -r "$t/sitio" "$t/web" -x .env -x storage -x .publicado.sha256
publicar > "$t/s"; grep -q 'por subir: 0' "$t/s"
echo dos > "$t/sitio/app/con espacio/a.php"; rm "$t/sitio/viejo.php"
publicar | tee "$t/s"; grep -q 'por subir: 1' "$t/s"; grep -q 'Retirados: 1' "$t/s"
diff -r "$t/sitio" "$t/web" -x .env -x storage -x .publicado.sha256
grep -q secreto "$t/web/.env"; grep -q log "$t/web/storage/l.log"
echo "Prueba de publicación correcta"
