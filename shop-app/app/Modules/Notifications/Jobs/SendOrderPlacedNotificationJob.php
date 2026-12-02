<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Notifications\Support\DeadLetterPublisher;
use App\Modules\Orders\DTOs\OrderPlacedPayload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * مهمة إرسال إشعار الطلب. يعمل داخل عامل RabbitMQ المستقل (حاوية notification-worker).
 *
 * دورة الحياة:
 *  1) يُنفَّذ handle()، فإن نجح تُؤكَّد الرسالة (ACK) ونختفي من الطابور.
 *  2) إن فشل: يُعاد المحاولة حسب $tries و backoff() (10 ثوانٍ ثم 60 ثم 300).
 *  3) بعد استنفاد المحاولات: يُنفَّذ failed()، فتُنشر الرسالة إلى DLQ قبل أن تُعدّ معالجة.
 */
final class SendOrderPlacedNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use Queueable;


    public int $tries = 4;

    /** @param array<string, int|string> $payload */
    public function __construct(public readonly array $payload)
    {
        $this->onQueue((string) config('shop.queues.notifications'));
    }

    /** @return list<int> الانتظار بالثواني بين المحاولات */
    public function backoff(): array
    {
        return [10, 10, 10];
    }

    public function handle(NotificationService $notifications): void
    {
        // وضع اختبار DLQ: يفشل كل تنفيذ فشلاً دائماً لنرى الرسالة تنتقل إلى الطابور الميت.
        if ((bool) config('notifications.force_failure')) {
            throw new RuntimeException('Simulated permanent failure (NOTIFICATION_FORCE_FAILURE=true).');
        }

        $notifications->sendOrderPlaced(OrderPlacedPayload::fromArray($this->payload));


// ملاحظة: لا نُرسل إشعارًا إلى DLQ هنا، لأننا نريد أن تُعاد المحاولة تلقائيًا عند الفشل. فقط بعد استنفاد المحاولات يُرسل إلى DLQ في failed().
        Log::info('notification.order_placed.sent', [
            'order_id' => $this->payload['order_id'] ?? null,
            'user_id' => $this->payload['user_id'] ?? null,
        ]);



    }

    public function failed(Throwable $e): void
    {
        Log::error('notification.order_placed.failed', [
            'order_id' => $this->payload['order_id'] ?? null,
            'error' => $e->getMessage(),
        ]);

        try {
            app(DeadLetterPublisher::class)->publish(
                json_encode($this->payload, JSON_THROW_ON_ERROR),
                $e->getMessage(),
            );
        } catch (Throwable $dlqError) {
            // إن تعذّر النشر إلى DLQ (مثلاً RabbitMQ متوقف) نسجّل ذلك بخطورة قصوى ولا نُخفي الخطأ الأصلي.
            Log::critical('notification.dlq.publish_failed', [
                'order_id' => $this->payload['order_id'] ?? null,
                'error' => $dlqError->getMessage(),
            ]);
        }
    }
}
