<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Exceptions;

use App\Shared\Exceptions\ApiException;
use Throwable;

final class InventoryUnavailableException extends ApiException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(
            'inventory-unavailable',
            'Inventory Service Unavailable',
            503,
            'The inventory service is temporarily unavailable. Please try again in a moment.',
            headers: ['Retry-After' => '5'],
            previous: $previous,
        );
    }
}
