<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Modules\Notifications\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Delivery log of every notification the system sends (audit + idempotency).
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $channel
 * @property string $reference unique business key, e.g. "order-placed:15"
 * @property array<string, mixed> $payload
 * @property NotificationStatus $status
 */
class NotificationRecord extends Model
{
    protected $table = 'notification_records';

    protected $fillable = ['user_id', 'type', 'channel', 'reference', 'payload', 'status', 'error', 'sent_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => NotificationStatus::class,
            'sent_at' => 'datetime',
        ];
    }
}
