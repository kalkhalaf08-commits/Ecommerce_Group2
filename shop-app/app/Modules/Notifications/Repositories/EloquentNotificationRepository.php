<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Repositories;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Models\NotificationRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class EloquentNotificationRepository implements NotificationRepositoryInterface
{
    public function firstOrCreatePending(string $userId, string $type, string $channel, string $reference, array $payload): NotificationRecord
    {
        return NotificationRecord::query()->firstOrCreate(
            ['reference' => $reference],
            [
                'user_id' => $userId,
                'type' => $type,
                'channel' => $channel,
                'payload' => $payload,
                'status' => NotificationStatus::Pending->value,
            ],
        );
    }

    public function markSent(NotificationRecord $record): void
    {
        $record->update(['status' => NotificationStatus::Sent->value, 'error' => null, 'sent_at' => now()]);
    }

    public function markFailed(NotificationRecord $record, string $error): void
    {
        $record->update(['status' => NotificationStatus::Failed->value, 'error' => mb_substr($error, 0, 1000)]);
    }

    public function paginateForUser(string $userId, int $perPage): LengthAwarePaginator
    {
        return NotificationRecord::query()->where('user_id', $userId)->latest('id')->paginate($perPage);
    }
}
