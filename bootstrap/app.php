<?php

use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SiteGuards;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Ties each login to the password it was made with, so changing or resetting a password
        // signs out every other device, "remember me" included.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            SiteGuards::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'page-cache' => CachePublicPage::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
