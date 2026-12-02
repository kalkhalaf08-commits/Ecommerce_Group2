<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;




final class AssignCorrelationId
{
    public const HEADER = 'X-Correlation-ID';
    public const CONTEXT_KEY = 'correlation_id';




// ? (Middleware) و تمرير الطلبات عبر هذا الوسيط   (Correlation ID).  يعني أن طلب سيحصل على "رقم تذكرة" فريد




    public function handle(Request $request, Closure $next): Response
    {

        $id = $this->resolve($request->header(self::HEADER));

        // 2. ختم الطلب الداخلي:
        Context::add(self::CONTEXT_KEY, $id);

        // 3. ختم الطلب الخارجي (وصل الاستلام):
        $request->headers->set(self::HEADER, $id);

        // 4. تمرير الطلب إلى باقي الوسطاء (Middleware) و إلى المتحكم (Controller):
        $response = $next($request);

        // 5. ختم الرد الخارجي (وصل التسليم):
        $response->headers->set(self::HEADER, $id);

        //! 6. تسليم الرد للزبون لتنتهي المهمة بنجاح.
        return $response;
    }










    // public function handle(Request $request, Closure $next): Response
    // {
    //     $id = $this->resolve($request->header(self::HEADER));

    //     Context::add(self::CONTEXT_KEY, $id);
    //     $request->headers->set(self::HEADER, $id);

    //     $response = $next($request);
    //     $response->headers->set(self::HEADER, $id); // lets the client quote the ID when reporting a problem

    //     return $response;
    // }

    // stops log injection

    private function resolve(?string $incoming): string
    {
        if ($incoming !== null && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }
}
