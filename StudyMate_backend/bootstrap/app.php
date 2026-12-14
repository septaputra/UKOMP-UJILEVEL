<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\EnsureMobileAuthenticated;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleMobileAuth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);
        $middleware->alias([
            'admin.auth' => EnsureAdminAuthenticated::class,
            'mobile.auth' => EnsureMobileAuthenticated::class,
            'mobile.throttle' => ThrottleMobileAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
