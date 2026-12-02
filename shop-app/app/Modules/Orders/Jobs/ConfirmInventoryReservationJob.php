<?php

declare(strict_types=1);

namespace App\Modules\Orders\Jobs;

use App\Shared\Inventory\Contracts\InventoryClientInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Safety net: the order is already saved, but the inline ConfirmQuantity call failed.
 * Retry with backoff so the inventory's 5-minute TTL job does not release stock for a real order.
 */
final class ConfirmInventoryReservationJob implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly string $reservationId)
    {
        $this->onQueue((string) config('shop.queues.inventory'));
    }

    /** @return list<int> seconds */
    public function backoff(): array
    {
        return [5, 15, 30, 60];
    }

    public function handle(InventoryClientInterface $inventory): void
    {
        $inventory->confirm($this->reservationId);
    }

    public function failed(Throwable $e): void
    {
        Log::critical('inventory.confirm.gave_up', [
            'reservation_id' => $this->reservationId,
            'error' => $e->getMessage(),
        ]);
    }
}
