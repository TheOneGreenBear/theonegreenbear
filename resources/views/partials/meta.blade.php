{{-- The page's title and description, for search results and for the card other sites and chat apps
     show when a link is shared. --}}
@php
    $shareTitle = ($title ?? null) ?: config('app.name');
    $shareDescription = ($description ?? null) ?: \App\Models\Setting::get('about.tagline');
    $canonical = \App\Support\CanonicalUrl::for(request(), $page ?? 1);
@endphp
<title>{{ $shareTitle === config('app.name') ? $shareTitle : $shareTitle.' · '.config('app.name') }}</title>
<meta name="description" content="{{ $shareDescription }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:type" content="{{ $type ?? 'website' }}">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:image" content="{{ ($image ?? null) ?: asset('img/social-card.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:url" content="{{ $canonical }}">
@endif
