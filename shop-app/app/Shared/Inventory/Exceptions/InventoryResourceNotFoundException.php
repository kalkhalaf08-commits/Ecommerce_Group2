<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Exceptions;

use App\Shared\Exceptions\ApiException;
use Throwable;

/** gRPC NOT_FOUND: unknown product (reserve/check) or unknown reservation (confirm/release). */
final class InventoryResourceNotFoundException extends ApiException
{
    public function __construct(string $detail = 'The product is not stocked by the inventory service.', ?Throwable $previous = null)
    {
        parent::__construct('product-not-stocked', 'Product Not Stocked', 422, $detail, previous: $previous);
    }
}
