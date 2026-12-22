#!/usr/bin/env bash
# Produce arhiva instalabilă pentru cPanel: cod + vendor (fără pachete de dezvoltare) + resurse compilate + imaginile locale.
# Utilizare: [NO_MEDIA=1] scripts/build-release.sh [director-ieșire]
#   NO_MEDIA=1 lasă deoparte copiile locale ale imaginilor (arhivă mică); pe server se refac din panou: Importuri catalog → Verifică imaginile.
#     (rulează pe mașina de dezvoltare; serverul nu are nevoie de Composer/Node)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${1:-$ROOT/dist}"
VERSION="$(tr -d ' \n' < "$ROOT/VERSION")"
WORK="$(mktemp -d)"
APP="$WORK/argento"
trap 'rm -rf "$WORK"' EXIT

mkdir -p "$APP" "$OUT"
MEDIA_EXCLUDE=(); SUFFIX=""
if [ "${NO_MEDIA:-0}" = "1" ]; then MEDIA_EXCLUDE=(--exclude='./public/media/wc/*' --exclude='./public/media/maistor/*'); SUFFIX="-fara-imagini"; fi
tar -C "$ROOT" \
  --exclude=./.git --exclude=./.github --exclude=./.env --exclude=./dist --exclude=./tests --exclude=./phpunit.xml --exclude=./node_modules \
  --exclude='./storage/logs/*' --exclude='./storage/framework/cache/data/*' --exclude='./storage/framework/sessions/*' --exclude='./storage/framework/views/*' \
  --exclude='./storage/app/onec-sim' --exclude='./storage/app/installed.lock' --exclude='./storage/install.secret' --exclude='./storage/app/backups' --exclude='./storage/app/wp-archive' --exclude=./arhiva-sit-vechi --exclude='./storage/app/private/*' \
  "${MEDIA_EXCLUDE[@]}" --exclude='.git' --exclude='./.phpunit.result.cache' --exclude='./vendor/*/*/tests' --exclude='./vendor/*/*/docs' \
  --exclude='./bootstrap/cache/*.php' --exclude='./public/media/ro' --exclude=./scripts --exclude=./.claude \
  -cf - . | tar -C "$APP" -xf -

# pachetele de dezvoltare se elimină local, fără descărcări
(cd "$APP" && composer install --no-dev --no-scripts --no-interaction --optimize-autoloader --quiet)
mkdir -p "$APP"/storage/{app,logs,framework/cache/data,framework/sessions,framework/views} "$APP/bootstrap/cache"
touch "$APP/storage/logs/.gitkeep"

# manifest cu sume de control: folosit la verificarea arhivei și de actualizări
(cd "$APP" && find . -type f ! -name MANIFEST.sha256 -print0 | sort -z | xargs -0 sha256sum > MANIFEST.sha256)

ZIP="$OUT/argento-$VERSION$SUFFIX.zip"
rm -f "$ZIP"
(cd "$WORK" && zip -qr "$ZIP" argento)
sha256sum "$ZIP" | tee "$ZIP.sha256"
echo "Fișiere: $(wc -l < "$APP/MANIFEST.sha256") · dimensiune: $(du -h "$ZIP" | cut -f1)"
