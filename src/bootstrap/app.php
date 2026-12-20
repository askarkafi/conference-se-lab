<?php

use App\Modules\Identity\Http\SetLocale;
use App\Modules\Identity\Http\EnsureRestoredData;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [SetLocale::class, EnsureRestoredData::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route('login', app()->getLocale()));
        $middleware->redirectUsersTo(fn (Request $request) => route('workspace', app()->getLocale()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
