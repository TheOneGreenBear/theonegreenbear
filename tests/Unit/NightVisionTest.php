<?php

test('the script that runs before the page is drawn leaves no names behind for other scripts', function () {
    $script = file_get_contents(__DIR__.'/../../resources/js/NightVision.js');

    // It is loaded as a plain script, so a name at the top level would be shared with every other script.
    expect($script)->not->toMatch('/^(import|export|const|let|var|function|class)\b/m');
});

test('the browser bar gets the same colour as the page', function (string $time, string $stylesheet) {
    $read = fn (string $file) => file_get_contents(__DIR__.'/../../resources/'.$file);

    preg_match('/--color-paper: (#\w{6});/', $read($stylesheet), $paper);
    preg_match("/{$time}: '(#\w{6})'/", $read('js/NightSwitch.js'), $bar);

    expect($bar[1])->toBe($paper[1]);

    foreach ($time === 'night' ? ['js/NightVision.js'] : ['views/partials/head.blade.php', 'views/welcome.blade.php'] as $file) {
        expect($read($file))->toContain($paper[1]);
    }
})->with([['day', 'css/app.css'], ['night', 'css/night.css']]);
