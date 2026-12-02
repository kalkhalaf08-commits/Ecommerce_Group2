<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Metrics\HttpMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Terminable middleware: terminate() runs AFTER the response was sent to the client (PHP-FPM
 * fastcgi_finish_request), so counting costs the user zero milliseconds.
 */
final class RecordHttpMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($request->is('metrics', 'up')) {
            
            return;
        }

        try {
            $start = (float) $request->server('REQUEST_TIME_FLOAT', microtime(true));

            app(HttpMetrics::class)->record($request->method(), $response->getStatusCode(), microtime(true) - $start);
        } catch (Throwable) {
        }
    }
}
