{{-- The bear, at a sensible size: the full-size artwork is over 800 KB, far too much for every page.
     The normal copy is sharp up to 128px wide; "large" is for the home page. --}}
@props(['large' => false])

<img data-bear src="{{ asset($large ? 'img/bear-760.webp' : 'img/bear-256.webp') }}" width="{{ $large ? 760 : 256 }}" height="{{ $large ? 879 : 296 }}" {{ $attributes->merge(['alt' => '']) }}>
