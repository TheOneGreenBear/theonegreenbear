#!/usr/bin/env bash
#
# Zero-downtime deploy for the Raspberry Pi. Run every couple of minutes by site-deploy.timer.
#
# Does nothing unless the tracked branch has a new commit. A new commit is built in its own
# release folder (dependencies, front-end build, tests). Only when every step passes does the
# database get backed up and migrated and the "current" link switch over. If the site doesn't
# answer afterwards, it switches straight back. A failed build never touches the live site.
#
# Usage: deploy.sh [--force]   (--force rebuilds even when nothing changed)

set -Eeuo pipefail

BASE=/srv/theonegreenbear
BRANCH=main
KEEP_RELEASES=5
# Optional settings (e.g. HEALTHCHECK_DEPLOY_URL) live outside the repo.
[[ -f "$BASE/deploy.env" ]] && source "$BASE/deploy.env"

umask 002
exec 9>"$BASE/.deploy.lock"
flock -n 9 || exit 0 # another deploy is still running

log() { echo "[$(date '+%F %T')] $*"; }
ping_monitor() { [[ -n "${HEALTHCHECK_DEPLOY_URL:-}" ]] && curl -fsS -m 10 --retry 3 "$HEALTHCHECK_DEPLOY_URL$1" >/dev/null || true; }

git --git-dir="$BASE/repo.git" fetch --quiet origin "+refs/heads/$BRANCH:refs/heads/$BRANCH"
NEW=$(git --git-dir="$BASE/repo.git" rev-parse "$BRANCH")
CURRENT=$(cat "$BASE/current/REVISION" 2>/dev/null || true)

if [[ "$NEW" == "$CURRENT" && "${1:-}" != "--force" ]]; then
    ping_monitor "" # still alive, nothing to do
    exit 0
fi

RELEASE="$BASE/releases/$(date +%Y%m%d%H%M%S)-${NEW:0:7}"
PREVIOUS=$(readlink -f "$BASE/current" 2>/dev/null || true)

fail() {
    log "Deploy of ${NEW:0:7} FAILED at line $1. The live site was not changed."
    rm -rf "$RELEASE"
    ping_monitor "/fail"
    exit 1
}
trap 'fail $LINENO' ERR

log "Deploying ${NEW:0:7} (was ${CURRENT:0:7})"
mkdir -p "$RELEASE"
git --git-dir="$BASE/repo.git" archive "$NEW" | tar -x -C "$RELEASE"
echo "$NEW" > "$RELEASE/REVISION"
cd "$RELEASE"

# 1. Build and test in isolation: dev dependencies, a throwaway .env, an in-memory database.
log "Installing dependencies and building assets"
composer install --no-interaction --prefer-dist --no-progress --quiet
npm ci --no-audit --no-fund --loglevel=error
npm run build >/dev/null
cp .env.example .env
php artisan key:generate --quiet

log "Running tests"
php artisan test --compact >/dev/null

# 2. Production shape: no dev packages or node_modules, the shared .env, storage and database.
rm -rf node_modules .env storage
ln -s "$BASE/shared/.env" .env
ln -s "$BASE/shared/storage" storage
# Composer's Laravel hooks would boot the app mid-swap, so skip them and run discovery afterwards.
composer install --no-dev --no-interaction --prefer-dist --no-progress --quiet --optimize-autoloader --no-scripts
rm -f bootstrap/cache/*.php # the test build's package list still names dev-only packages
php artisan package:discover --quiet

# 3. Back up the database, migrate, cache config/routes/views.
DB="$BASE/shared/database/database.sqlite"
if [[ -s "$DB" ]]; then
    sqlite3 -cmd '.timeout 60000' "$DB" ".backup '$BASE/backups/pre-deploy-$(date +%Y%m%d%H%M%S)-${NEW:0:7}.sqlite'"
fi
php artisan migrate --force --no-interaction
php artisan optimize --quiet

# 4. Go live atomically, then make sure the site answers; switch back if it doesn't.
trap - ERR
ln -sfn "$RELEASE" "$BASE/current.new"
mv -Tf "$BASE/current.new" "$BASE/current"
sudo /usr/bin/systemctl reload php8.4-fpm

if ! curl -fsS -m 15 -o /dev/null "http://127.0.0.1/up"; then
    log "New release did not answer on /up; rolling back"
    if [[ -n "$PREVIOUS" && -d "$PREVIOUS" ]]; then
        ln -sfn "$PREVIOUS" "$BASE/current.new"
        mv -Tf "$BASE/current.new" "$BASE/current"
        sudo /usr/bin/systemctl reload php8.4-fpm
    fi
    rm -rf "$RELEASE"
    ping_monitor "/fail"
    exit 1
fi

# 5. Tidy up: keep the newest releases and a fortnight of pre-deploy backups.
ls -1dt "$BASE"/releases/*/ | tail -n +$((KEEP_RELEASES + 1)) | xargs -r rm -rf
find "$BASE/backups" -name 'pre-deploy-*.sqlite' -mtime +14 -delete

log "Live: ${NEW:0:7}"
ping_monitor ""
