#!/usr/bin/env bash
#
# One-time (and safe to re-run) setup of the site on a Raspberry Pi running Raspberry Pi OS
# (Debian 13). Run from a copy of this folder:
#
#   sudo bash setup.sh git@github.com:<owner>/<repo>.git
#
# Installs the web stack, lays out /srv/theonegreenbear, wires up Nginx and the systemd timers,
# and creates a read-only GitHub deploy key. See README.md for the manual steps around it.

set -Eeuo pipefail

REPO_URL=${1:?Usage: sudo bash setup.sh git@github.com:<owner>/<repo>.git}
DEPLOY_USER=${SUDO_USER:-theonegreenbear}
BASE=/srv/theonegreenbear
KIT=$(cd "$(dirname "$0")" && pwd)

echo "== Packages"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq --no-install-recommends \
    nginx php8.4-fpm php8.4-cli php8.4-opcache php8.4-sqlite3 php8.4-mbstring php8.4-xml php8.4-curl \
    php8.4-zip php8.4-bcmath php8.4-intl composer nodejs npm git unzip sqlite3 curl rsync acl \
    ca-certificates >/dev/null

echo "== Folders"
mkdir -p "$BASE"/{releases,backups,deploy} \
    "$BASE"/shared/database \
    "$BASE"/shared/storage/{app/public,framework/{cache/data,sessions,views},logs}
touch "$BASE/shared/database/database.sqlite"
chown -R "$DEPLOY_USER":www-data "$BASE"
chmod -R g+rwX "$BASE/shared"
chmod o= "$BASE/shared" # the settings and the database are nobody else's business
find "$BASE/shared" -type d -exec chmod g+s {} +
# Both the deploy user and PHP (www-data) can always read and write the shared data,
# whichever of them created a file.
setfacl -R -m "u:www-data:rwX,u:$DEPLOY_USER:rwX" "$BASE/shared"
setfacl -dR -m "u:www-data:rwX,u:$DEPLOY_USER:rwX" "$BASE/shared"
# The backups hold everything the database does. Only the deploy user needs them, so nobody else,
# PHP included, can get at them.
setfacl -R -b "$BASE/backups"
chmod -R u=rwX,go= "$BASE/backups"

install -m 755 -o "$DEPLOY_USER" "$KIT/deploy.sh" "$KIT/backup.sh" "$BASE/deploy/"
if [[ ! -f "$BASE/shared/.env" ]]; then
    install -m 640 -o "$DEPLOY_USER" -g www-data "$KIT/env.production.example" "$BASE/shared/.env"
    echo "   Created $BASE/shared/.env from the template: fill it in before the first deploy."
fi

echo "== GitHub deploy key"
KEY="/home/$DEPLOY_USER/.ssh/github_deploy"
if [[ ! -f "$KEY" ]]; then
    sudo -u "$DEPLOY_USER" ssh-keygen -q -t ed25519 -N '' -C "theonegreenbear-pi-deploy" -f "$KEY"
fi
if ! grep -q 'Host github.com' "/home/$DEPLOY_USER/.ssh/config" 2>/dev/null; then
    printf 'Host github.com\n    IdentityFile %s\n    IdentitiesOnly yes\n' "$KEY" >> "/home/$DEPLOY_USER/.ssh/config"
    chown "$DEPLOY_USER": "/home/$DEPLOY_USER/.ssh/config"
    chmod 600 "/home/$DEPLOY_USER/.ssh/config"
fi
sudo -u "$DEPLOY_USER" sh -c 'ssh-keyscan -t ed25519 github.com >> ~/.ssh/known_hosts 2>/dev/null; sort -u -o ~/.ssh/known_hosts ~/.ssh/known_hosts'
if [[ ! -d "$BASE/repo.git" ]]; then
    sudo -u "$DEPLOY_USER" git clone --quiet --bare "$REPO_URL" "$BASE/repo.git" \
        || echo "   Could not clone yet: add this deploy key (read-only) to the repo, then re-run: $(cat "$KEY.pub")"
fi

echo "== PHP-FPM limits"
install -m 644 "$KIT/php-fpm-pool.conf" /etc/php/8.4/fpm/pool.d/zz-site.conf
install -D -m 644 "$KIT/systemd/php-fpm.conf" /etc/systemd/system/php8.4-fpm.service.d/site.conf
systemctl daemon-reload
php-fpm8.4 -t >/dev/null 2>&1 || { echo "PHP-FPM config test failed"; php-fpm8.4 -t; exit 1; }
systemctl restart php8.4-fpm

echo "== Nginx"
install -m 644 "$KIT/nginx.conf" /etc/nginx/sites-available/theonegreenbear
ln -sfn /etc/nginx/sites-available/theonegreenbear /etc/nginx/sites-enabled/theonegreenbear
rm -f /etc/nginx/sites-enabled/default
nginx -t -q
systemctl reload-or-restart nginx

echo "== Permissions for the deploy script"
echo "$DEPLOY_USER ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm" > /etc/sudoers.d/020-site-deploy
chmod 440 /etc/sudoers.d/020-site-deploy
visudo -cq

echo "== Timers"
install -m 644 "$KIT"/systemd/*.service "$KIT"/systemd/*.timer /etc/systemd/system/
systemctl daemon-reload
systemctl enable nginx php8.4-fpm >/dev/null 2>&1
# Deploys only start once .env is filled in and the repo is cloned (see README.md).
systemctl enable --now site-scheduler.timer site-backup.timer >/dev/null 2>&1

echo "Done. Next: fill in $BASE/shared/.env, then: sudo systemctl enable --now site-deploy.timer"
