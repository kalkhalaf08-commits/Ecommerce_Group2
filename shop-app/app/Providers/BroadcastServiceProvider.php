<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

/**
 * يسجّل مسار التفويض للقنوات الخاصة ويحمّل قواعد القنوات.
 *
 * مسار التفويض /api/v1/broadcasting/auth محمي بـ JWT (وليس بالجلسة) لأن المشروع يعتمد على JWT.
 * React يرسل التوكن في ترويسة Authorization عند كل طلب تفويض.
 */
final class BroadcastServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Broadcast::routes([
            'prefix' => 'api/v1',
            'middleware' => ['api', 'jwt.auth'],
        ]);

        require base_path('routes/channels.php');
    }
}
