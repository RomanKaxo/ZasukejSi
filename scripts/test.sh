#!/usr/bin/env bash
# Jedno prostředí pro celou sadu testů (audit v5).
#
# Potřebuje PHP s rozšířeními intl (administrace Filament), pdo_sqlite + sqlite3
# (testy běží nad SQLite v paměti) a gd (UploadedFile::fake()->image() v pěti testech
# s nahráváním fotek). CI (.github/workflows/tests.yml) je má všechna; lokálně se chybějící
# rozšíření doplní z adresáře modulů, pokud tam jsou jako .so soubory.
#
# Použití:  scripts/test.sh [argumenty phpunit, např. --filter PhotosManager]
#           PHP_BIN=/cesta/k/php scripts/test.sh
set -euo pipefail
cd "$(dirname "$0")/.."

PHP_BIN="${PHP_BIN:-php}"
EXT_DIR="$("$PHP_BIN" -r 'echo ini_get("extension_dir");')"
LOADED="$("$PHP_BIN" -m)"
FLAGS=()
for ext in intl pdo_sqlite sqlite3 gd exif bcmath iconv; do
  if ! grep -qix "$ext" <<<"$LOADED" && [ -f "$EXT_DIR/$ext.so" ]; then
    FLAGS+=(-d "extension=$ext")
  fi
done

MISSING=()
LOADED_NOW="$("$PHP_BIN" "${FLAGS[@]}" -m)"
for ext in intl pdo_sqlite gd; do
  grep -qix "$ext" <<<"$LOADED_NOW" || MISSING+=("$ext")
done
if [ ${#MISSING[@]} -gt 0 ]; then
  echo "VAROVÁNÍ: v tomto PHP chybí rozšíření: ${MISSING[*]}." >&2
  echo "  bez intl selže ~61 testů administrace, bez gd 5 testů s nahráním obrázku (hlásí 'GD extension is not installed')." >&2
fi

exec "$PHP_BIN" -d memory_limit=2G "${FLAGS[@]}" vendor/bin/phpunit "$@"
