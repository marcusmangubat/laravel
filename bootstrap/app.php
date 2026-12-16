
<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\EnsureFieldOffice;
use App\Http\Middleware\EnsureAdmin;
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

        // EthioDeploy's proxy (Traefik, often with Cloudflare in front) terminates
        // TLS and forwards plain HTTP with X-Forwarded-Proto. Trusting it keeps
        // generated URLs, Secure cookies, and Inertia visits on the https origin.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO |
                Request::HEADER_X_FORWARDED_PREFIX |
                Request::HEADER_X_FORWARDED_AWS_ELB,
        );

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
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->create();
