# TheOneGreenBear

Personal site in a cinematic "intel file" style: games, anime, music, code, a blog and a training log,
with accounts for visitors and an admin area for the owner. Built with Laravel 12, Livewire (Volt),
Flux and Tailwind CSS.

## What's on the site

| Page | Route | Content |
| --- | --- | --- |
| Home | `/` | Hero, numbered bento grid, About teaser, latest post, contact |
| About / Now | `/about`, `/now` | Bio, quick facts, toolkit, socials and the "Now" section (edited in admin) |
| Projects | `/projects` | Public GitHub repositories (synced) |
| Games | `/games` | Steam library (synced) |
| Anime | `/anime` | MyAnimeList list (synced) |
| Spotify | `/spotify` | Now playing and top tracks (synced) |
| Gym | `/gym` | Training log, 12-week consistency strip, personal bests |
| Uses | `/uses` | Hardware, software and desk kit |
| Blog | `/blog`, `/blog/tag/{tag}`, `/feed` | Markdown posts with a contents list, coloured code, tags, search, RSS, reactions and comments |
| Guestbook | `/guestbook` | Notes from logged-in visitors (moderated) |
| Contact | `/contact` | Contact form (rate limited, honeypot, stored + optional email) |
| Debrief | `/debrief`, `/debrief/{year}` | A year in numbers: an activity calendar, biggest gains, best shows, most played games and music |
| Field station | `/station` | The computer the site runs on: temperature, load, memory, uptime and when each sync last ran |

`/sitemap.xml` lists the public pages and published posts. Ctrl+K (or `/`) opens quick search from any
page.

Steam, MyAnimeList and GitHub only say how things stand now, so the syncs also keep a **daily log** of
what moved on each day. The debrief is built from it: a year is complete if the site ran all through it.

## Accounts

**Visitors** who register can comment on posts, sign the guestbook, react to posts, save posts,
projects, games and anime to their favourites, and recommend things to the owner. Their dashboard
(`/dashboard`) shows all of that, including the status of and any reply to their recommendations.
Comments and guestbook notes wait for approval before they are public.

**The owner** is the account whose email matches `SITE_OWNER_EMAIL`. Logging in takes them to
`/admin`:

- **Overview**: counts and a to-do list (pending comments, unread messages, failing syncs...)
- **Blog posts**: write in Markdown with live preview; drafts, scheduling, tags, cover image
- **Gym log**: log workouts with exercises, sets, reps and kg; "repeat today" for routine days
- **Uses**: add, edit and reorder setup items
- **Curation**: hide, pin or add a note to synced projects, games and anime (syncs never undo this)
- **Moderation**: approve, hide, pin or delete comments and guestbook notes
- **Recommendations**: set a status and reply
- **Messages**: contact-form inbox
- **Users**: search, verify, suspend, remove content or delete accounts
- **Integrations**: sync status per provider and "Sync now"
- **Site settings**: About and Now copy, social links, privacy notice details, and switches for
  registration, comments, guestbook, recommendations, the field station and maintenance mode

## Privacy and security

The site is set up for UK GDPR:

- **Privacy notice** at `/privacy`, linked from the navbar, home footer, registration and contact
  forms. It describes what the site actually does and quotes the retention periods from config. Fill
  in who runs the site (and optionally hosting and email providers) in Admin > Site settings.
- **Access and portability**: Settings > Your data downloads everything linked to an account as JSON.
- **Erasure**: deleting an account removes its comments, guestbook notes, favourites, reactions,
  recommendations and contact messages.
- **Retention**: contact messages are deleted after `SITE_KEEP_CONTACT_MESSAGES_MONTHS` (12) and their
  IP addresses wiped after `SITE_KEEP_IP_ADDRESSES_DAYS` (30), both by the daily scheduler.
- **No tracking**: only strictly necessary cookies, so no cookie banner.

Security:

- **Pages**: security headers (HSTS on an `https://` production site), secure session cookies when
  `APP_URL` is `https://`, escaped Markdown, and a content security policy that only runs the site's
  own scripts. New code therefore can't use inline `<script>` tags or `onclick` attributes: put it in
  `resources/js`. Something from another host has to be allowed in `App\Support\ContentSecurityPolicy`.
  If the policy ever breaks a page, `SITE_CSP_REPORT_ONLY=true` switches it to just logging.
- **Accounts**: 10+ character passwords checked against known breaches in production, two-factor
  authentication, and passkeys (Settings > Passkeys). Changing the password signs out every other
  device; Settings > Devices lists them. People get an email when their account is used in a new
  browser, when their password or email address changes, when a passkey is added and when two-factor
  authentication is switched off.
- **Limits** on log-in, sign-up, contact and community actions, per visitor and for the whole site.
- **Packages**: a weekly check for known vulnerabilities, weekly update pull requests, and no code of
  their own while they are being installed (`.npmrc`).

The admin overview warns about debug mode on the live site, a non-HTTPS `APP_URL`, the owner not using
two-factor authentication, and an unfinished privacy notice.

For the live site, set `APP_ENV=production` and `APP_DEBUG=false`, and turn on two-factor
authentication for the owner account. Report a security problem as described in
`/.well-known/security.txt`.

## Setup

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate
```

Set `SITE_OWNER_EMAIL`, then register with that email to get the admin area. The provider keys in
`.env.example` turn on each sync. Contact-form emails use the normal `MAIL_*` settings and go to
`SITE_CONTACT_EMAIL` (or the owner email).

Passkeys only work on the address in `APP_URL` (with or without `www.`), port included, and only over
HTTPS or on `localhost`. With `php artisan serve` that means `APP_URL=http://localhost:8000`, opened under
that name.

Syncs and housekeeping run from the scheduler, so production needs the usual cron entry:

```cron
* * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
```

For local development, `php artisan db:seed` also adds made-up demo content (posts, workouts, uses
items, a demo visitor) when `APP_ENV=local`.

## Tests

```bash
php artisan test
```
