<?php

return [

    /*
    | Email of the account that owns the site. Only this user can see and use
    | owner-only actions such as connecting Spotify. Leave empty to disable them.
    */
    'owner_email' => env('SITE_OWNER_EMAIL'),

    /*
    | Where the owner is. The site's own clock runs on UTC; this one is for
    | greeting them and for knowing which day it is there.
    */
    'timezone' => 'Europe/London',

    /*
    | Where new contact-form messages are emailed. Messages are always kept in
    | the admin inbox; leave empty to skip the email.
    */
    'contact_email' => env('SITE_CONTACT_EMAIL', env('SITE_OWNER_EMAIL')),

    /*
    | How long personal data is kept (UK GDPR storage limitation). The privacy
    | notice quotes these numbers, so change them here rather than in the copy.
    */
    'retention' => [
        // Contact-form messages are deleted this many months after they arrive.
        'contact_messages_months' => (int) env('SITE_KEEP_CONTACT_MESSAGES_MONTHS', 12),
        // The sender's IP address (kept only to deal with abuse) is wiped sooner.
        'ip_address_days' => (int) env('SITE_KEEP_IP_ADDRESSES_DAYS', 30),
    ],

    /*
    | Abuse limits. Per-visitor limits stop one source; the site-wide caps stop
    | floods spread over many addresses (botnets) from burying the inbox or
    | getting the sending email account blocked.
    */
    'limits' => [
        'registrations_per_ip_per_hour' => (int) env('SITE_REGISTRATIONS_PER_IP_PER_HOUR', 3),
        'registrations_per_day' => (int) env('SITE_REGISTRATIONS_PER_DAY', 50),
        'contact_messages_per_day' => (int) env('SITE_CONTACT_MESSAGES_PER_DAY', 50),
        // Beyond this, new messages still reach the admin inbox but aren't emailed.
        'contact_emails_per_hour' => (int) env('SITE_CONTACT_EMAILS_PER_HOUR', 5),
    ],

    /*
    | Set to true to try out changes to the Content-Security-Policy: the browser then only
    | logs what it would have blocked. Also the quick way out if the policy breaks a page.
    */
    'csp_report_only' => (bool) env('SITE_CSP_REPORT_ONLY', false),

    /*
    | Finished public pages kept for logged-out visitors, so the Pi doesn't rebuild
    | them on every visit. Any content change clears them straight away; the time
    | limit only matters for things that change without a save (e.g. "2 hours ago").
    */
    'page_cache' => [
        'enabled' => (bool) env('SITE_PAGE_CACHE', true),
        'seconds' => (int) env('SITE_PAGE_CACHE_SECONDS', 300),
    ],

    /*
    | Starting copy for the editable pages. Everything here can be changed from
    | Admin > Site settings; these values only show until something is saved.
    */
    'defaults' => [
        'about.tagline' => 'Developer. Gamer. Anime enjoyer. Gym regular.',
        'about.body' => "I build things for the web, mostly with Laravel and Livewire.\n\nWhen I'm not writing code I'm usually in a game, halfway through a series, or at the gym. This site pulls all of that together in one place.",
        'about.location' => 'United Kingdom',
        'about.role' => 'Web developer',
        'about.skills' => 'PHP, Laravel, Livewire, Tailwind CSS, JavaScript, MySQL',
        'now.body' => "- Finishing this website\n- Working through my backlog on Steam\n- Training four days a week",
        'now.updated_on' => null,
        'socials' => [],
        // Who runs the site, for the privacy notice (UK GDPR requires the controller to be named).
        'privacy.controller' => null,
        // Optional address for privacy requests; the contact form is offered either way.
        'privacy.email' => null,
        // Extra Markdown for the privacy notice's "Who else handles it" section.
        'privacy.notes' => null,
        'privacy.reviewed_on' => null,
        'maintenance.enabled' => false,
        'maintenance.message' => 'The site is getting some work done. Back soon.',
        'registration.enabled' => true,
        'guestbook.enabled' => true,
        'comments.enabled' => true,
        'recommendations.enabled' => true,
        // The page about the computer the site runs on; its readings also stop when this is off.
        'station.enabled' => true,
        // The garage page's logbook: the number plate and the costs only show if the owner wants that.
        'garage.plate' => null,
        'garage.show_costs' => false,
    ],

    /* Social networks the settings page offers, in display order. */
    'social_networks' => [
        'github' => 'GitHub',
        'steam' => 'Steam',
        'myanimelist' => 'MyAnimeList',
        'spotify' => 'Spotify',
        'x' => 'X',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'twitch' => 'Twitch',
        'discord' => 'Discord',
    ],

];
