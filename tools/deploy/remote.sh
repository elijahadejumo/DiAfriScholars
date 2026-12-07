#!/usr/bin/env bash
# Runs ON THE SERVER, from the site folder. GitHub Actions calls it after
# uploading freshly built CSS/JS to public/build-next/ (the server needs no Node).
#
#   bash tools/deploy/remote.sh <commit-sha>
#
# Safe to re-run. The database, .env and storage/ are not touched by git.
set -euo pipefail

cd "$(dirname "$0")/../.."
SHA="${1:-origin/main}"
PHP="${PHP_BIN:-php8.5}"     # must match the site's PHP version in CloudPanel
COMPOSER="$(command -v composer)"

"$PHP" artisan down --retry=15 || true
trap '"$PHP" artisan up' EXIT     # always bring the site back, even if a step fails

git fetch --quiet origin main
git reset --hard "$SHA"

mkdir -p resources/views    # Laravel's default view path; this app keeps its views in Modules/

"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress

if [ -d public/build-next ]; then
    rm -rf public/build
    mv public/build-next public/build
fi

"$PHP" artisan migrate --force
"$PHP" artisan storage:link >/dev/null 2>&1 || true
"$PHP" artisan optimize

echo "Deployed $(git rev-parse --short HEAD)"
