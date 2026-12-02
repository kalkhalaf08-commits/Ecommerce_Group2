<?php

declare(strict_types=1);

namespace App\Shared\Inventory\DTOs;

final class ItemAvailability
{
    public function __construct(
        public readonly string $productId,
        public readonly int $requestedQuantity,
        public readonly int $availableQuantity,
        public readonly bool $sufficient,
    ) {
    }

    /** @return array<string, int|bool> */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'requested_quantity' => $this->requestedQuantity,
            'available_quantity' => $this->availableQuantity,
            'sufficient' => $this->sufficient,
        ];
    }
}
