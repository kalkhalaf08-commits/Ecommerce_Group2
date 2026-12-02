<?php

declare(strict_types=1);

namespace App\Modules\Orders\Exceptions;

use App\Shared\Exceptions\ApiException;

final class ProductNotAvailableException extends ApiException
{
    /** @param list<int> $productIds */
    public function __construct(array $productIds)
    {
        parent::__construct(
            'Some products are not available.',
            422,
        );
    }
}
