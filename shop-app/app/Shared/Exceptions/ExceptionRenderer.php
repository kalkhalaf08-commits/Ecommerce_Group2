<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Single place that converts ANY exception into an RFC 9457 problem document.
 * Returning null lets Laravel fall back to its default rendering (non-API requests).
 */
final class ExceptionRenderer
{
    public function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (!$request->is('api/*') && !$request->expectsJson()) {
            return null;
        }
        return match (true) {
            $e instanceof ApiException => ApiResponse::error($e->getMessage(), $e->status, $e->data, $e->errorCode),
            $e instanceof ValidationException => ApiResponse::error($e->getMessage(), 422, $e->errors(), 'validation_error'),
            $e instanceof AuthenticationException => ApiResponse::error($e->getMessage(), 401, null, 'unauthenticated'),
            $e instanceof AuthorizationException => ApiResponse::error($e->getMessage(), 403, null, 'forbidden'),
            $e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException => ApiResponse::error($e->getMessage(), 404, null, 'not_found'),
            $e instanceof MethodNotAllowedHttpException => ApiResponse::error($e->getMessage(), 405, null, 'method_not_allowed'),
            $e instanceof ThrottleRequestsException => ApiResponse::error('You have exceeded the number of attempts allowed. Please try again later.', 429, null, 'too_many_requests'),
            $e instanceof HttpExceptionInterface => ApiResponse::error($e->getMessage(), $e->getStatusCode(), null, 'http_error'),
            default => ApiResponse::error('Internal Server Error' . $e, 500, null, 'internal_server_error'),
        };
    }
}
