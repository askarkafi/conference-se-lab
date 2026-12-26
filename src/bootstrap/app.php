<?php

use App\Modules\Identity\Http\SetLocale;
use App\Modules\Identity\Http\EnsureRestoredData;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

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
        $exceptions->context(function (Throwable $error): array {
            $request = request();
            if (! $request->routeIs('papers.index', 'papers.show')) {
                return [];
            }

            $id = $request->attributes->get('paper_error_id') ?? (string) Str::uuid();
            $request->attributes->set('paper_error_id', $id);

            return [
                'request_id' => $id,
                'route_name' => $request->route()->getName(),
                'worker_pid' => getmypid(),
                'exception_type' => $error::class,
            ];
        });
        $exceptions->respond(function (Response $response, Throwable $error, Request $request): Response {
            $id = $request->attributes->get('paper_error_id');
            if ($response->getStatusCode() >= 500 && $id !== null) {
                $response->headers->set('X-Request-ID', $id);
            }

            return $response;
        });
        $exceptions->dontFlash(['code']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
