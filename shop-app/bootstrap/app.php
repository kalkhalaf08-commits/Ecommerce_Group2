<?php

use App\Shared\Exceptions\ApiException;
use App\Shared\Exceptions\ExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::get('/metrics', \App\Http\Controllers\MetricsController::class)->name('metrics');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\ForceJsonResponse::class);
        $middleware->prepend(\App\Http\Middleware\AssignCorrelationId::class);
        $middleware->append(\App\Http\Middleware\RecordHttpMetrics::class);
        $middleware->alias([
            'active.session' => \App\Modules\Users\Http\Middleware\EnsureActiveSession::class,
            'role' => \App\Modules\Users\Http\Middleware\RoleMiddleware::class,
            'etag' => \App\Http\Middleware\ETagMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->dontReport([ApiException::class]);

        $exceptions->render(
            fn(Throwable $e, Request $request) => app(ExceptionRenderer::class)->render($e, $request)
        );
    })->create();
