<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Repositories;

use App\Modules\Notifications\Models\NotificationRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface
{
    /**
     * Returns the existing record for this business key, or creates a PENDING one.
     *
     * @param array<string, mixed> $payload
     */
    public function firstOrCreatePending(string $userId, string $type, string $channel, string $reference, array $payload): NotificationRecord;

    public function markSent(NotificationRecord $record): void;

    public function markFailed(NotificationRecord $record, string $error): void;

    public function paginateForUser(string $userId, int $perPage): LengthAwarePaginator;
}
