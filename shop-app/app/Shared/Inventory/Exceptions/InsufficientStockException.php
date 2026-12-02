<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Exceptions;

use App\Shared\Exceptions\ApiException;
use Throwable;

/**
 * Raised when the inventory service rejects a reservation. The inventory service
 * sends the ACTUAL remaining quantity in gRPC trailing metadata, which we surface
 * to the user as a friendly message plus a machine-readable "remaining_quantity".
 */
final class InsufficientStockException extends ApiException
{
    public function __construct(
        public readonly ?string $productId,
        public readonly ?int $remainingQuantity,
        ?Throwable $previous = null,
    ) {
        $subject = $productId !== null ? sprintf('product #%d', $productId) : 'one of the requested products';

        $detail = match (true) {
            $remainingQuantity === null => sprintf('Not enough stock is available for %s.', $subject),
            $remainingQuantity <= 0 => sprintf('Sorry, %s is out of stock.', $subject),
            default => sprintf('Sorry, only %d unit(s) of %s remain in stock. Please lower the quantity and try again.', $remainingQuantity, $subject),
        };

        parent::__construct(
            'insufficient-stock',
            'Insufficient Stock',
            409,
            $detail,
            ['product_id' => $productId, 'remaining_quantity' => $remainingQuantity],
            previous: $previous,
        );
    }
}
