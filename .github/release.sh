#!/usr/bin/env bash
set -euo pipefail
[[ "$TARGET" == staging || "$TARGET" == production ]]
[[ "$ROOT" == /* && "$ROOT" != / && "$HEALTH_URL" == https://*/up ]]
[[ -L "$ROOT/current" && -f "$ROOT/shared/.env" && -d "$ROOT/shared/storage" ]]
previous=$(readlink -f "$ROOT/current")
[[ -f "$previous/artisan" && "$previous" == "$ROOT/releases/"* ]]
next="$ROOT/releases/$GITHUB_SHA-$GITHUB_RUN_ID-$GITHUB_RUN_ATTEMPT"
mkdir "$next"
git archive HEAD | tar -x -C "$next"
cd "$next"
ln -s "$ROOT/shared/.env" .env
rmdir storage 2>/dev/null || mv storage storage.dist
ln -s "$ROOT/shared/storage" storage
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php artisan config:cache --no-interaction
php -r '$cfg=require "bootstrap/cache/config.php"; exit($cfg["app"]["env"]===getenv("TARGET") && rtrim($cfg["app"]["url"],"/")."/up"===getenv("HEALTH_URL") ? 0 : 1);'
php artisan hostino:preflight --target="$TARGET" --no-interaction
php artisan route:cache --no-interaction
# Only backward-compatible migrations are eligible for a rolling release.
php artisan migrate --force --no-interaction
activate() {
  ln -s "$1" "$ROOT/.switch-$GITHUB_RUN_ID"
  mv -Tf "$ROOT/.switch-$GITHUB_RUN_ID" "$ROOT/current"
}
rollback() {
  trap - ERR
  activate "$previous"
  cd "$previous"
  php artisan queue:restart --no-interaction
  exit 1
}
activate "$next"
trap rollback ERR
php artisan queue:restart --no-interaction
php artisan schedule:interrupt --no-interaction
test "$(curl --max-time 20 --silent --show-error --retry 2 -o /dev/null -w '%{http_code}' "$HEALTH_URL")" = 200
trap - ERR
