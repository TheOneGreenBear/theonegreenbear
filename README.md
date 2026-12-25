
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
| Garage | `/garage` | Interactive 3D Jaguar XF 2.2d with a fault finder (see below) |
| Uses | `/uses` | Hardware, software and desk kit |
| Blog | `/blog`, `/blog/tag/{tag}`, `/feed` | Markdown posts with tags, search, RSS, reactions and comments |
| Guestbook | `/guestbook` | Notes from logged-in visitors (moderated) |
| Contact | `/contact` | Contact form (rate limited, honeypot, stored + optional email) |

`/sitemap.xml` lists the public pages and published posts.

## Garage

`/garage` shows the car in 3D next to a fault finder: search a symptom or fault code, then work through
the checks while the model points at each part. The 3D view is drawn in code with
[three.js](https://threejs.org), so there are no model files. The body follows
the scale drawings in Jaguar's handbook to a couple of centimetres, and the engine bay, the side of the boot
and parts of the underside were placed from photos. The page ticks the parts checked on the car itself, and says
which ones match Jaguar's workshop manual. The manual's 2.2 diesel pages were written for the same engine in
another car, so they're only used for parts built into the engine. The mechanical parts are simplified shapes in
roughly the right place, not Jaguar CAD.

To add to it, edit the JSON in `resources/garage` (the format is described in
`app/Support/CarManual.php`). Faults and codes need nothing else. A new part also needs a shape with the
same key in one of the files in `resources/js/garage`: `body.js`, `trim.js`, `cabin.js`, `mechanics.js`,
`details.js`, `fittings.js`, `running.js` or `modules.js`. If it bolts to the engine and goes in `mechanics.js` or
`details.js`, add it to the list in `layout.js` too.

Part numbers (`numbers.json`) come from sellers' listings that cover the 2.2 diesel: three parts sellers and, for
a few parts, Jaguar's own parts shop. A number is left out when the sellers disagree.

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
  registration, comments, guestbook, recommendations and maintenance mode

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

Security: security headers on every page (HSTS on an `https://` production site), secure session
cookies when `APP_URL` is `https://`, 10+ character passwords checked against known breaches in
production, rate-limited log-in, contact and community actions, and escaped Markdown. The admin
overview warns about debug mode on the live site, a non-HTTPS `APP_URL`, the owner not using
two-factor authentication, and an unfinished privacy notice.

For the live site, set `APP_ENV=production` and `APP_DEBUG=false`, and turn on two-factor
authentication for the owner account.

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
