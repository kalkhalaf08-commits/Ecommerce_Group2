<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ETagMiddleware
{
    /**
     * [إصلاح] الإصدار السابق كان يحسب ETag لكل الردود (POST والأخطاء أيضاً) لأن شرط التخطي كان معطّلاً بتعليق،
     * ويحتوي import غير مستخدم (Lcobucci Sha256). الآن: GET/HEAD + 200 فقط، ويتخطى الردود المتدفقة.
     * عند تطابق If-None-Match يحوّل Symfony الرد إلى 304 بلا جسم.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->isMethodCacheable() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $content = $response->getContent();
        if ($content === false || $content === '') {
            return $response; // BinaryFile / Streamed
        }

        $response->setEtag(hash('sha256', $content), true);
        $response->isNotModified($request); // يضبط 304 تلقائياً عند التطابق

        return $response;
    }
}
