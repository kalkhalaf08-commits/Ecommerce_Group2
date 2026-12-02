<?php

declare(strict_types=1);

namespace App\Modules\Orders\Events;

use App\Modules\Orders\Models\Order;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * يُبث عند تغيير حالة الطلب إلى قناة خاصة بهذا الطلب "orders.{id}".
 *
 * الخصوصية: قناة كل طلب تُفوَّض لصاحبه فقط (انظر routes/channels.php)，
 * فلا يستطيع زبون آخر الاشتراك في تحديثات طلب ليس له.
 */
final class OrderStatusChangedBroadcast implements ShouldBroadcastNow
{
    /** الطابور الذي يُنفَّذ فيه البث */
    //public string $broadcastQueue = 'broadcasts';

    public function __construct(
        public readonly string $orderId,
        public readonly string $status,
    ) {
    }

    public static function fromOrder(Order $order): self
    {
        return new self($order->id, $order->status->value);
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('orders.' . $this->orderId)];
    }

    /** الاسم الذي يستمع إليه React: '.order.status.changed' */
    public function broadcastAs(): string
    {
        return 'order.status.changed';
    }

    /** @return array<string, int|string|bool> */
    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->orderId,
            'status' => $this->status,
            // "Approved" في واجهة الزبون تعني حالة confirmed (موافقة المسؤول)
            'approved' => $this->status === 'confirmed',
        ];
    }
}
