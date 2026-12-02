<?php

declare(strict_types=1);

namespace App\Modules\Orders\Events;

use App\Modules\Orders\DTOs\OrderPlacedPayload;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * يُبث عند إنشاء طلب جديد إلى قناة الأدمن الخاصة "admin.orders".
 *
 * ShouldBroadcastNow: الحدث يُرسل فورًا، وليس عبر الطابور.
 * PrivateChannel: لا يستقبله إلا من يجتاز routes/channels.php (الأدمن فقط).
 */
final class OrderPlacedBroadcast implements ShouldBroadcastNow
{
   // public string $broadcastQueue = 'broadcasts';

    public function __construct(public readonly OrderPlacedPayload $payload)
    {
    }
//اين سابث
    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.orders')];
    }

    /** الاسم الذي يستمع إليه React: '.order.placed' */
    public function broadcastAs(): string
    {
        return 'order.placed';
    }

    /** @return array<string, int|string> محتوى الرسالة المرسلة إلى المتصفح */
    public function broadcastWith(): array
    {
        return $this->payload->toArray();
    }
}
