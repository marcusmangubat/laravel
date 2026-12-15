<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureInertiaResponse
{
    public function handle(Request $request, Closure $next): Response 
    {
        $response = $next($request);

        if (! $request->headers->has('X-Inertia')
            || $response->headers->get('X-Inertia') === 'true'
            || $response->headers->has('X-Inertia-Location')
            || $response->isRedirection()) {
            return $response;
        }

        $status = $response->getStatusCode() >= 400
            ? $response->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;

        Log::warning('Inertia request returned a non-Inertia response.', [
            'route' => $request->route()?->getName() ?? $request->path(),
            'method' => $request->method(),
            'response_status' => $response->getStatusCode(),
            'content_type' => $response->headers->get('Content-Type'),
        ]);

        return Inertia::render('errors/http', [
            'status' => $status,
        ])->toResponse($request)->setStatusCode($status);
    }
}
