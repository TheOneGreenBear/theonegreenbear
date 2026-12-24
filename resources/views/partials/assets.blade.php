{{-- The two fonts every page uses, fetched early so the text doesn't change font while the page loads. --}}
@foreach (['bodoni-moda/files/bodoni-moda-latin-500-normal', 'instrument-sans/files/instrument-sans-latin-400-normal'] as $font)
    <link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset("node_modules/@fontsource/{$font}.woff2") }}" crossorigin>
@endforeach
@vite(['resources/css/app.css', 'resources/js/app.js'])
