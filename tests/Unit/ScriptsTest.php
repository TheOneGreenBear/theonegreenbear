<?php

test('every script is loaded by a page or by another script', function () {
    $folder = dirname(__DIR__, 2).'/resources/js';
    $files = array_diff(glob($folder.'/{*,*/*}.js', GLOB_BRACE), glob($folder.'/{*,*/*}.test.js', GLOB_BRACE));
    $code = implode("\n", array_map(file_get_contents(...), $files));
    // Loaded by the pages themselves (partials/assets and partials/night-vision).
    $startingPoints = ['app', 'NightVision'];

    foreach ($files as $file) {
        $name = basename($file, '.js');

        if (! in_array($name, $startingPoints, true)) {
            expect(preg_match("#(import|from) ?\(?['\"]\.[./\w]*/{$name}['\"]#", $code))->toBe(1, "Nothing loads {$name}.js");
        }
    }
});
