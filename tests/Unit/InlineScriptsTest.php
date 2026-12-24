<?php

// The Content-Security-Policy stops inline scripts and handlers from running (see
// App\Support\ContentSecurityPolicy), so one of these in a view would silently do nothing.
test('views contain no inline scripts or event handlers', function () {
    $offenders = [];
    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../resources/views', FilesystemIterator::SKIP_DOTS));

    foreach ($views as $view) {
        // Leave out Blade comments, and blocks of data such as JSON-LD, which are never run.
        $html = preg_replace(['/{{--.*?--}}/s', '/<script type="application\/[^>]*>/'], '', file_get_contents($view->getPathname()));

        if (preg_match('/\son[a-z]+="|<script(?![^>]*\ssrc=)/', $html)) {
            $offenders[] = $view->getFilename();
        }
    }

    expect($offenders)->toBe([]);
});
