<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@include('partials.meta')
<meta name="theme-color" content="#d8dad1">

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@include('partials.assets')
{{-- Framed site pages are dark-only; the light/system switch only applies to the dashboard area. --}}
@unless ($forceDark ?? false)
    @fluxAppearance
@endunless
