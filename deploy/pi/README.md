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
| `nginx.conf` | Serves `current/public`, trusts Cloudflare's visitor IP and HTTPS headers from the local tunnel only. |

Layout under `/srv/theonegreenbear`: `repo.git` (bare clone), `releases/`, `current` (link to the
live release), `shared/` (`.env`, `storage/`, `database/database.sqlite`), `backups/`, `deploy/`.

## Setting up a Pi from scratch

1. Flash Raspberry Pi OS Lite (64-bit) with SSH public-key login. An NVMe SSD is better than an SD card.
2. Copy this folder to the Pi and run `sudo bash setup.sh git@github.com:<owner>/<repo>.git`.
3. Add the deploy key it prints to the repo (Settings > Deploy keys, read-only) and run it again.
4. Fill in `/srv/theonegreenbear/shared/.env` (template: `env.production.example`). Reuse the old
   host's `APP_KEY` and copy its database to `shared/database/database.sqlite` when moving.
5. First deploy: `/srv/theonegreenbear/deploy/deploy.sh --force`, then
   `sudo systemctl enable --now site-deploy.timer`.
6. Install `cloudflared`, create a tunnel to `http://localhost:80` for the domain, and install it as
   a service (`sudo cloudflared service install <token>`).
7. Optional: `HEALTHCHECK_DEPLOY_URL` / `HEALTHCHECK_BACKUP_URL` in `/srv/theonegreenbear/deploy.env`
   for Healthchecks.io pings, and an rclone remote called `offsite` for off-Pi backups.

The base system is also hardened: SSH keys only, ufw allowing SSH and HTTP from the home network
only, fail2ban, and unattended security upgrades with a 04:00 reboot when needed.

## Day to day

- Deploy log: `journalctl -u site-deploy -e`
- Deploy now: `sudo systemctl start site-deploy`
- Roll back: point `current` at an older folder in `releases/`
  (`ln -sfn <release> /srv/theonegreenbear/current && sudo systemctl reload php8.4-fpm`)
- Restore a backup: turn on maintenance mode in Admin > Site settings, copy the current database
  somewhere safe, `gunzip -c backups/daily-<date>.sqlite.gz > shared/database/database.sqlite`, then
  turn maintenance mode off.
