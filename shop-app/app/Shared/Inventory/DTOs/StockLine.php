<?php

declare(strict_types=1);

namespace App\Shared\Inventory\DTOs;

final class StockLine
{
    public function __construct(
        public readonly string $productId,
        public readonly int $quantity,
    ) {
    }
}
