<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Mail\OrderPlacedMail;
use App\Modules\Notifications\Repositories\NotificationRepositoryInterface;
use App\Modules\Orders\DTOs\OrderPlacedPayload;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class NotificationService
{
    public function __construct(private readonly NotificationRepositoryInterface $records)
    {
    }

    /**
     * Runs inside the queue worker. Idempotent: RabbitMQ delivers at-least-once, so a redelivered
     * message for an order that was already e-mailed is acknowledged without sending a second mail.
     */
    public function sendOrderPlaced(OrderPlacedPayload $order): void
    {
        $record = $this->records->firstOrCreatePending(
            $order->userId,
            'order_placed',
            'mail',
            'order-placed:' . $order->orderId,
            $order->toArray(),
        );

        if ($record->status === NotificationStatus::Sent) {
            return;
        }

        // المستلم: بريد الزبون إن وُجد (الحساب بالهاتف غالباً بلا بريد)، وإلا بريد الاختبار من الإعدادات
        $recipient = $order->customerEmail ?: config('notifications.fallback_email');
        if (empty($recipient)) {
            // لا مستلم للبريد: الإشعار يبقى داخل التطبيق فقط
            $this->records->markSent($record);

            return;
        }

        try {
            Mail::to($recipient)->send(new OrderPlacedMail($order));
            $this->records->markSent($record);
        } catch (Throwable $e) {
            $this->records->markFailed($record, $e->getMessage());

            throw $e; // let the queue retry with backoff
        }
    }

    /** إشعار داخل التطبيق بتغيّر حالة الطلب. مرة واحدة لكل حالة (idempotent). */
    public function sendOrderStatus(string $userId, string $orderId, string $orderNumber, string $status): void
    {
        $record = $this->records->firstOrCreatePending(
            $userId,
            'order_status',
            'in_app',
            'order-status:' . $orderId . ':' . $status,
            ['order_number' => $orderNumber, 'status' => $status],
        );

        if ($record->status === NotificationStatus::Sent) {
            return;
        }

        // بريد الزبون عبر SMTP. إن فشل الإرسال تُعاد المحاولة من العامل (لا تُسجَّل sent).
        $user = \App\Modules\Users\Models\User::query()->find($userId);
        $recipient = $user?->email ?: config('notifications.fallback_email');
        if (! empty($recipient)) {
            \Illuminate\Support\Facades\Mail::to($recipient)
                ->send(new \App\Modules\Notifications\Mail\OrderStatusMail($orderNumber, $status));
        }

        $this->records->markSent($record);
    }

    public function listForUser(string $userId, int $perPage): LengthAwarePaginator
    {
        return $this->records->paginateForUser($userId, $perPage);
    }
}
