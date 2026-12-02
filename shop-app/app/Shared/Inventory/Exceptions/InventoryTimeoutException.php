<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Exceptions;

use App\Shared\Exceptions\ApiException;
use Throwable;

final class InventoryTimeoutException extends ApiException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(
            'inventory-timeout',
            'Inventory Service Timeout',
            504,
            'The inventory service took too long to respond, so your request was cancelled. No order was created and you were not charged. Please try again.',
            previous: $previous,
        );
    }
}
