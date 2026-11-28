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
| Blog | `/blog`, `/blog/tag/{tag}`, `/feed` | Markdown posts with tags, search, RSS, reactions and comments |
| Guestbook | `/guestbook` | Notes from logged-in visitors (moderated) |
| Contact | `/contact` | Contact form (rate limited, honeypot, stored + optional email) |

`/sitemap.xml` lists the public pages and published posts.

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
- **Site settings**: About and Now copy, social links, and switches for registration, comments,
  guestbook, recommendations and maintenance mode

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
