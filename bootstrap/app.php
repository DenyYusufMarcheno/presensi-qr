<?php

use App\Http\Middleware\EnsurePasswordChange;
use App\Http\Middleware\EnsureUserHasRole;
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
        $middleware->web(append: [EnsurePasswordChange::class]);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->context(function (): array {
            $request = request();
            $routeUri = $request->route()?->uri();

            // FR-LG-02
            return [
                'url' => $routeUri === null
                    ? $request->url()
                    : $request->getSchemeAndHttpHost().'/'.ltrim($routeUri, '/'),
                'method' => $request->method(),
                'user_id' => $request->user()?->getAuthIdentifier(),
            ];
        });
    })->create();
