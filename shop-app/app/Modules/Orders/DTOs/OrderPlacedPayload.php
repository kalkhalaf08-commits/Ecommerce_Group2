<?php

declare(strict_types=1);

namespace App\Modules\Orders\DTOs;

use App\Modules\Orders\Models\Order;
use App\Modules\Users\Models\User;

/**
 * Primitive-only snapshot carried by OrderPlacedEvent and the queued notification job,
 * so the Notifications module never has to reach into the Orders module's database.
 */
final class OrderPlacedPayload
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $userId,
        public readonly string $customerName,
        public readonly string $customerEmail,
        public readonly string $totalAmount,
        public readonly int $itemCount,
        public readonly string $placedAt,
        // Human-readable order number (shown in the e-mail). Defaults to 0 so messages that were queued
        // before this field existed can still be deserialised.
        public readonly int $orderNumber = 0,
    ) {
    }

    public static function from(Order $order, User $user): self
    {
        return new self(
            $order->id,
            $user->id,
            $user->name,
            (string) ($user->email ?? ''),
            (string) $order->total_amount,
            (int) $order->items->sum('quantity'),
            $order->created_at?->toIso8601String() ?? now()->toIso8601String(),
            (int) $order->order_number,
        );
    }

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'user_id' => $this->userId,
            'customer_name' => $this->customerName,
            'customer_email' => $this->customerEmail,
            'total_amount' => $this->totalAmount,
            'item_count' => $this->itemCount,
            'placed_at' => $this->placedAt,
            'order_number' => $this->orderNumber,
        ];
    }

    /** @param array<string, int|string> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['order_id'],
            (string) $data['user_id'],
            (string) $data['customer_name'],
            (string) $data['customer_email'],
            (string) $data['total_amount'],
            (int) $data['item_count'],
            (string) $data['placed_at'],
            (int) ($data['order_number'] ?? 0),
        );
    }
}
