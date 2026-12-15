
<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureFieldOffice;
use App\Http\Middleware\EnsureInertiaResponse;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Trust Render reverse proxy to recognize HTTPS requests
        $middleware->trustProxies(at: '*');

        // Custom middleware aliases
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'field' => EnsureFieldOffice::class,
            'nocache' => PreventBackHistory::class,
        ]);

        // Web middleware 
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnsureInertiaResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->create();
