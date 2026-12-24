#!/usr/bin/env bash
#
# Nightly database backup, run by site-backup.timer. Takes a consistent SQLite snapshot (safe
# while the site is running), compresses it and keeps a fortnight. If rclone has a remote called
# "offsite" configured, the snapshot is copied there too, so a dead SD card doesn't take the
# backups with it.

set -Eeuo pipefail
umask 077 # the backups hold everything the database does

BASE=/srv/theonegreenbear
KEEP_DAYS=14
[[ -f "$BASE/deploy.env" ]] && source "$BASE/deploy.env"

ping_monitor() { [[ -n "${HEALTHCHECK_BACKUP_URL:-}" ]] && curl -fsS -m 10 --retry 3 "$HEALTHCHECK_BACKUP_URL$1" >/dev/null || true; }
trap 'ping_monitor /fail' ERR

DB="$BASE/shared/database/database.sqlite"
FILE="$BASE/backups/daily-$(date +%Y%m%d).sqlite"

# Without a timeout, it gives up as soon as the site happens to be saving something.
sqlite3 -cmd '.timeout 60000' "$DB" ".backup '$FILE'"
sqlite3 "$FILE" "PRAGMA integrity_check;" | grep -qx ok
gzip -f "$FILE"

find "$BASE/backups" -name 'daily-*.sqlite.gz' -mtime +$KEEP_DAYS -delete

if command -v rclone >/dev/null && rclone listremotes 2>/dev/null | grep -qx 'offsite:'; then
    rclone copy "$FILE.gz" "offsite:theonegreenbear-backups/" --quiet
    rclone delete "offsite:theonegreenbear-backups/" --min-age "${KEEP_DAYS}d" --quiet
fi

ping_monitor ""
