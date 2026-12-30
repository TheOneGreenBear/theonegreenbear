<x-layouts.site :title="__('Privacy')" :description="__('What personal data this site keeps, why, for how long, and your rights.')">
    <x-glass-panel class="w-full max-w-4xl p-6 md:p-10">
        <x-file-header
            number="11"
            :title="__('Privacy')"
            :subtitle="__('What this site keeps about you, why, for how long, and what you can do about it.')"
            :stats="$reviewedOn ? [__('Last reviewed') => $reviewedOn->format('j M Y')] : []"
        />

        <article class="file-prose">
            <p>{{ __('The short version: no ads, no analytics, no tracking cookies, and nothing is sold or shared for marketing. You can browse the whole site without giving any personal data. If you make an account or send a message, the details below explain what is kept.') }}</p>

            <h2>{{ __('Who is responsible') }}</h2>
            <p>
                {{ __('This site is run by :controller, who is the data controller under UK GDPR.', ['controller' => $controller]) }}
                {{ __('For anything about your data, use the') }} <a href="{{ route('contact') }}">{{ __('contact form') }}</a>@if ($email) {{ __('or email') }} <a href="mailto:{{ $email }}">{{ $email }}</a>@endif.
            </p>

            <h2>{{ __('What is collected and why') }}</h2>
            <ul>
                <li><strong>{{ __('Your account') }}</strong>: {{ __('name, email address and a hashed password (the password itself is never stored). For a passkey, its name and public key: your fingerprint or face never leaves your device. Used to log you in and run the features you signed up for. Lawful basis: providing the service you asked for.') }}</li>
                <li><strong>{{ __('Things you post') }}</strong>: {{ __('comments, guestbook notes, reactions, saved favourites and recommendations, shown with your name where they are public. Comments and guestbook notes are checked before they go live. Lawful basis: providing the service you asked for.') }}</li>
                <li><strong>{{ __('Your clearance') }}</strong>: {{ __('a level and a list of entries on your file, worked out from your approved comments and guestbook notes, reactions, favourites, recommendations and whether you use a passkey or two-factor log-in. That happens when you open your file, put something on it or download your data; it is a game, decides nothing about you and is shown to nobody else. Hidden jokes you find are only noted, with the date, when you press the button to put them on file, and you can shred them there. Lawful basis: providing the service you asked for.') }}</li>
                <li><strong>{{ __('Contact messages') }}</strong>: {{ __('the name, email address and message you send, plus your IP address. Used to reply to you; the IP address is only kept to deal with spam and abuse. Lawful basis: legitimate interests (answering you and keeping the form usable).') }}</li>
                <li><strong>{{ __('Security data') }}</strong>: {{ __('your IP address and browser details are kept with your session while you use the site, and failed log-ins are briefly counted. You get an email with the time, browser and IP address when your account is used in a new browser, your password or email address changes, a passkey is added or two-factor log-in is switched off. Lawful basis: legitimate interests (keeping accounts and the site secure).') }}</li>
            </ul>

            <h2>{{ __('How long it is kept') }}</h2>
            <ul>
                <li>{{ __('Account data and the things you post: until you delete your account (or remove the item yourself).') }}</li>
                <li>{{ trans_choice('Contact messages: deleted automatically after :count month.|Contact messages: deleted automatically after :count months.', $messageMonths, ['count' => $messageMonths]) }} {{ trans_choice('The IP address on a message is wiped after :count day.|The IP address on a message is wiped after :count days.', $ipDays, ['count' => $ipDays]) }}</li>
                <li>{{ trans_choice('Session data: removed after :count minute of inactivity, or when you log out.|Session data: removed after :count minutes of inactivity, or when you log out.', config('session.lifetime'), ['count' => config('session.lifetime')]) }}</li>
            </ul>

            <h2>{{ __('Who else handles it') }}</h2>
            <ul>
                <li>{{ __('The hosting provider that runs the site and its database, and the email service that delivers account and contact emails. They only process data on this site\'s behalf.') }}</li>
                <li>{{ __('Cover art and images on the Games, Anime, Spotify and Projects pages load from Steam, MyAnimeList, Spotify and GitHub. Your browser contacts those services directly, so they see your IP address, as with any website.') }}</li>
                <li>{{ __('When you choose a password, a short, anonymous fragment of its hash may be checked against the Have I Been Pwned breach list. Your password and email are never sent.') }}</li>
                @if (\App\Rules\Turnstile::enabled())
                    <li>{{ __('The registration and contact forms use Cloudflare Turnstile to tell people from bots. It checks your browser and connection, does not use tracking cookies, and is used only for that check.') }}</li>
                @endif
            </ul>
            @if ($notes)
                {{ $notes }}
            @endif

            <h2>{{ __('Cookies') }}</h2>
            <p>{{ __('Only cookies the site needs to work: one that keeps your session and log-in, one that protects forms from forgery, one that marks a browser you have logged in from (so you are only emailed about new ones), and a "remember me" cookie if you tick that box. Your light/dark choice is saved in your own browser. None of these track you across other sites, so there is no cookie banner.') }}</p>

            <h2>{{ __('Your rights') }}</h2>
            <ul>
                <li><strong>{{ __('See and take your data') }}</strong>: {{ __('download everything linked to your account as a file from') }} @auth<a href="{{ route('data.edit') }}">{{ __('Settings, Your data') }}</a>@else{{ __('Settings, Your data, once logged in') }}@endauth.</li>
                <li><strong>{{ __('Correct it') }}</strong>: {{ __('change your name and email in your profile settings.') }}</li>
                <li><strong>{{ __('Delete it') }}</strong>: {{ __('deleting your account in your profile settings erases it along with your comments, guestbook notes, favourites, reactions, recommendations, discoveries and contact messages.') }}</li>
                <li><strong>{{ __('Object or restrict') }}</strong>: {{ __('ask through the contact form and it will be looked at within one month.') }}</li>
                <li><strong>{{ __('Complain') }}</strong>: {{ __('if you are unhappy with how your data is handled, you can complain to the Information Commissioner\'s Office at') }} <a href="https://ico.org.uk/make-a-complaint/" rel="noopener" target="_blank">ico.org.uk</a>.</li>
            </ul>

            <h2>{{ __('Keeping it safe') }}</h2>
            <p>{{ __('The site is served over HTTPS only, passwords are hashed, log-ins are rate limited, two-factor authentication is available for every account, and access to the admin area is limited to the site owner.') }}</p>

            <h2>{{ __('Changes') }}</h2>
            <p>{{ __('If this notice changes in a way that matters, the date at the top will change too.') }}</p>
        </article>
    </x-glass-panel>
</x-layouts.site>
