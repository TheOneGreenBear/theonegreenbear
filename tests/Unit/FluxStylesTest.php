<?php

test('no page uses a Flux component whose styles are left out of the stylesheet', function () {
    $root = dirname(__DIR__, 2);

    preg_match_all('#@source not \'[^\']+/flux/([a-z-]+)#', file_get_contents($root.'/resources/css/app.css'), $matches);
    $leftOut = $matches[1];

    expect($leftOut)->not->toBeEmpty();

    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/views', FilesystemIterator::SKIP_DOTS));

    foreach ($views as $view) {
        preg_match_all('/<flux:([a-z-]+)/', file_get_contents($view->getPathname()), $used);

        expect(array_values(array_intersect($used[1], $leftOut)))
            ->toBe([], $view->getFilename().' uses a component listed under "@source not" in resources/css/app.css');
    }
});
