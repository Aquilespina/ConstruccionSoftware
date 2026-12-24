#!/usr/bin/env bash
# Publica ./paquete por FTPS. Compara con la lista de huellas guardada en el servidor y sube
# solo lo que cambió, por lotes: si la conexión se corta, el siguiente intento sigue donde quedó.
# Solo borra archivos que publicó antes este mismo script; nunca .env ni storage/.
# Uso: FTP_USERNAME=… LFTP_PASSWORD=… publicar-ftp.sh <carpeta> <servidor> <destino>
set -euo pipefail
origen=$(realpath "$1"); servidor=$2; destino=$3
lista=.publicado.sha256
trabajo=$(mktemp -d); trap 'rm -rf "$trabajo"' EXIT
cd "$trabajo"

ftp() {
  lftp -c "set cmd:fail-exit yes; set ftp:ssl-force ${FTP_TLS:-yes}; set ftp:ssl-protect-data ${FTP_TLS:-yes};
    set ssl:verify-certificate ${FTP_VERIFICAR:-yes}; set net:timeout 30; set net:max-retries 8;
    set net:reconnect-interval-base 5; set net:reconnect-interval-max 60; set mirror:parallel-transfer-count 4;
    open --env-password -u '$FTP_USERNAME' '$servidor'; $1"
}

(cd "$origen" && find . -type f -printf '%P\0' | LC_ALL=C sort -z | xargs -0 sha256sum) > nueva
# Si el listado falla se detiene; solo una lista ausente significa primera publicación
ftp "cls -1a $destino" > remoto
if grep -qE "(^|/)$lista\$" remoto; then ftp "get $destino$lista -o subida"; else : > subida; fi

LC_ALL=C sort nueva > a; LC_ALL=C sort subida > b
LC_ALL=C comm -23 a b | cut -c67- > cambiados
echo "Archivos: $(wc -l < nueva) · por subir: $(wc -l < cambiados)"

guardar() { ftp "put -O $destino subida -o $lista"; }

split -l 500 -d -a 4 cambiados lote.
for lote in lote.*; do
  [ -s "$lote" ] || continue
  rm -rf envio; mkdir envio
  rsync -a --files-from="$lote" "$origen/" envio/
  # Sin la barra final: con ella, lftp crearía $destino/envio en vez de publicar en $destino
  ftp "mirror -R --transfer-all --no-perms --no-symlinks envio ${destino%/}"
  # La huella nueva sustituye a la anterior de los mismos archivos
  awk 'NR==FNR { l[$0]; next } !(substr($0, 67) in l)' "$lote" subida > resto
  awk 'NR==FNR { l[$0]; next } substr($0, 67) in l' "$lote" nueva | cat resto - > subida.tmp
  mv subida.tmp subida
  guardar
  echo "Subidos $(wc -l < "$lote") ($lote)"
done

cut -c67- nueva | LC_ALL=C sort > a; cut -c67- subida | LC_ALL=C sort > b
LC_ALL=C comm -13 a b | grep -vE '^(\.env|storage/)' > sobran || true
if [ -s sobran ]; then
  { while read -r f; do echo "rm -f \"$destino$f\";"; done < sobran; } > borrar
  ftp "$(cat borrar)"
  cp nueva subida; guardar
  echo "Retirados: $(wc -l < sobran)"
fi
echo "Publicación completa"
