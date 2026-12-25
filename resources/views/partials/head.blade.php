<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@include('partials.meta')
<meta name="theme-color" content="#d8dad1">

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@include('partials.assets')
{{-- Public pages have night vision (the switch in the navbar); the admin area has Flux's own light/dark setting. --}}
@if ($nightVision ?? false)
    @include('partials.night-vision')
@else
    @fluxAppearance
@endif
