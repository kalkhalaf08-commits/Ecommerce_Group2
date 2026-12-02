<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

/**
 * إشعار تغيّر حالة الطلب. يعمل في عامل RabbitMQ بالخلفية، فلا ينتظره الأدمن.
 * يُعاد المحاولة تلقائياً حسب backoff، وتبقى الرسالة في الطابور حتى تُعالج.
 */
final class SendOrderStatusNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 4;

    /** @param array<string, string> $payload */
    public function __construct(public readonly array $payload)
    {
        $this->onQueue((string) config('shop.queues.notifications'));
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 10, 10];
    }

    public function handle(NotificationService $notifications): void
    {
        $notifications->sendOrderStatus(
            $this->payload['user_id'],
            $this->payload['order_id'],
            $this->payload['order_number'],
            $this->payload['status'],
        );
    }
}
