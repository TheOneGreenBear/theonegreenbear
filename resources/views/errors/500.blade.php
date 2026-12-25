{{-- Something broke on the site itself. That can be the database, so this page asks nothing of it: no
     menu, no settings and nobody logged in. --}}
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="robots" content="noindex">
        <title>{{ __('Something broke') }} · {{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        @vite(['resources/css/app.css'])
        @include('partials.night-vision')
    </head>
    <body class="theme-greenbear flex min-h-screen items-center justify-center bg-paper p-6 text-center text-ink antialiased">
        <main class="max-w-xl">
            <p class="font-mono text-[10px] uppercase tracking-[0.3em] text-ink/70"><span class="mr-3 bg-ink px-1.5 py-0.5 text-paper">{{ $exception->getStatusCode() }}</span>{{ __('File // Damaged') }}</p>
            <x-bear class="mx-auto mt-8 w-28" />
            <h1 class="mt-8 font-display text-4xl uppercase leading-none md:text-5xl">{{ __('Something broke') }}<span class="text-azuki">.</span></h1>
            <p class="mx-auto mt-6 max-w-sm font-mono text-xs uppercase leading-relaxed tracking-[0.2em] text-ink/60">{{ __('This one is on the site, not on you. It has been written down, so try again in a few minutes.') }}</p>
            <p class="mt-8"><a href="/" class="notice-button">{{ __('Home') }}</a></p>
        </main>
    </body>
</html>
