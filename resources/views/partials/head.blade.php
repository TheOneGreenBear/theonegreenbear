<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ filled($title ?? null) ? $title.' · '.config('app.name') : config('app.name') }}</title>
<meta name="description" content="{{ $description ?? \App\Models\Setting::get('about.tagline') }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta name="theme-color" content="#d8dad1">

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600|bodoni-moda:500,700" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
{{-- Framed site pages are dark-only; the light/system switch only applies to the dashboard area. --}}
@unless ($forceDark ?? false)
    @fluxAppearance
@endunless
