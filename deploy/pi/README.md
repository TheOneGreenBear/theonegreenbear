# Raspberry Pi hosting

Runs the site on a Raspberry Pi 5 with no manual upkeep: it comes back by itself after a power cut,
deploys every new commit on `main`, and never puts a broken build live.

```
Visitors -> Cloudflare (HTTPS) -> Cloudflare Tunnel -> Pi: Nginx -> PHP-FPM -> Laravel + SQLite
GitHub (main) <- site-deploy.timer checks every 2 minutes
```

## What runs on the Pi

| Piece | What it does |
| --- | --- |
| `deploy.sh` via `site-deploy.timer` | Every 2 minutes: if `main` has a new commit, builds it in `releases/<time>-<sha>`, runs the test suite, backs up and migrates the database, switches `current` over and checks `/up`. Any failure leaves the live site untouched; a release that doesn't answer is rolled back. Keeps 5 releases. |
| `site-scheduler.timer` | `php artisan schedule:run` every minute (syncs, retention clean-up, pruning). |
| `backup.sh` via `site-backup.timer` | Nightly SQLite snapshot with an integrity check, 14 days kept, copied to an rclone remote named `offsite` if one is set up. |
| `nginx.conf` | Serves `current/public`, compresses text, lets browsers keep pictures and build files, trusts Cloudflare's visitor IP and HTTPS headers from the local tunnel only. |
| `php-fpm-pool.conf`, `systemd/php-fpm.conf` | Cap what PHP can use, and what it can reach if someone ever broke in through the site: no starting programs, no home folders, no changes to the system. The scheduler can't reach home folders or change the system either. |

Layout under `/srv/theonegreenbear`: `repo.git` (bare clone), `releases/`, `current` (link to the
live release), `shared/` (`.env`, `storage/`, `database/database.sqlite`), `backups/`, `deploy/`.

## Setting up a Pi from scratch

1. Flash Raspberry Pi OS Lite (64-bit) with SSH public-key login. An NVMe SSD is better than an SD card.
2. Copy this folder to the Pi and run `sudo bash setup.sh git@github.com:<owner>/<repo>.git`.
3. Add the deploy key it prints to the repo (Settings > Deploy keys, read-only) and run it again.
4. Fill in `/srv/theonegreenbear/shared/.env` (template: `env.production.example`). When moving, reuse
   the old host's `APP_KEY` and restore a backup of its database (see below).
5. First deploy: `/srv/theonegreenbear/deploy/deploy.sh --force`, then
   `sudo systemctl enable --now site-deploy.timer`.
6. Install `cloudflared`, create a tunnel to `http://localhost:80` for the domain, and install it as
   a service (`sudo cloudflared service install <token>`).
7. Optional: `HEALTHCHECK_DEPLOY_URL` / `HEALTHCHECK_BACKUP_URL` in `/srv/theonegreenbear/deploy.env`
   for Healthchecks.io pings, and an rclone remote called `offsite` for off-Pi backups. The backups hold
   visitors' names and email addresses, so make it a `crypt` remote, which encrypts them on the way out.

The base system is also hardened: SSH keys only, ufw allowing SSH and HTTP from the home network
only, fail2ban, and unattended security upgrades with a 04:00 reboot when needed.

## Day to day

- Deploy log: `journalctl -u site-deploy -e`
- Deploy now: `sudo systemctl start site-deploy`
- Roll back: point `current` at an older folder in `releases/`
  (`ln -sfn <release> /srv/theonegreenbear/current && sudo systemctl reload php8.4-fpm`)
- Use a new version of the files in this folder: a deploy leaves the system alone, so run
  `sudo bash /srv/theonegreenbear/current/deploy/pi/setup.sh git@github.com:<owner>/<repo>.git` again. It
  puts the files from the repo in place of the ones on the Pi and restarts PHP, which takes a second.
- Restore a backup (the site can stay on):

  ```bash
  cd /srv/theonegreenbear
  db() { sqlite3 -cmd '.timeout 60000' shared/database/database.sqlite "$1"; }
  db ".backup 'backups/before-restore.sqlite'"
  gunzip -c backups/daily-<date>.sqlite.gz > backups/restore.sqlite
  db ".restore 'backups/restore.sqlite'"
  php current/artisan migrate --force && php current/artisan cache:clear
  rm backups/restore.sqlite
  ```

  Don't copy a file over `database.sqlite` instead: the last changes are kept in `database.sqlite-wal`
  next to it, and would end up in the restored one.
