<?php

declare(strict_types=1);

namespace App\Shared\Inventory\DTOs;

final class StockCheckResult
{
    /** @param list<ItemAvailability> $items */
    public function __construct(
        public readonly array $items,
        public readonly bool $allAvailable,
    ) {
    }
}
