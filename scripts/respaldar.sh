#!/usr/bin/env bash
# Respaldo cifrado de la base de datos y los documentos. Uso y restauración: documentos/MANUAL_TECNICO.md
set -euo pipefail
umask 077

APLICACION=${APLICACION:-/srv/gestor-documental}
DESTINO=${DESTINO:-/var/respaldos/gestor-documental}
CREDENCIALES=${CREDENCIALES:-/root/gestor-respaldo.cnf}
FRASE=${FRASE:-/root/gestor-respaldo.clave}
BASE=${BASE:-gestor_documental}
DIAS=${DIAS:-30}

mkdir -p "$APLICACION/storage/app/private/documentos"
nombre="respaldo_$(date +%Y-%m-%d_%H%M).tar.gz.gpg"
trabajo=$(mktemp -d)
trap 'rm -rf "$trabajo"' EXIT

# Primero la base y después los archivos: así, todo documento registrado tiene su archivo en el respaldo
mysqldump --defaults-extra-file="$CREDENCIALES" --single-transaction --no-tablespaces "$BASE" > "$trabajo/base.sql"
tar -C "$APLICACION/storage/app/private" -cf "$trabajo/documentos.tar" documentos

tar -C "$trabajo" -czf - base.sql documentos.tar |
    gpg --batch --pinentry-mode loopback --passphrase-file "$FRASE" --symmetric --cipher-algo AES256 -o "$DESTINO/$nombre.parcial"

cd "$DESTINO"
# Un respaldo interrumpido conserva el nombre .parcial y no se confunde con uno válido
mv "$nombre.parcial" "$nombre"
sha256sum "$nombre" > "$nombre.sha256"
find . -maxdepth 1 -name 'respaldo_*' -mtime "+$DIAS" -delete
echo "Respaldo creado: $DESTINO/$nombre"
