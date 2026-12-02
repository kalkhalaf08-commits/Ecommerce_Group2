<?php

declare(strict_types=1);

namespace App\Modules\Orders\Exceptions;

use App\Shared\Exceptions\ApiException;
final class OrderCreationFailedException extends ApiException
{
    public function __construct()
    {
        parent::__construct(
            'order-creation-failed',
            500,
            'We could not save your order because of an internal error. The items held for you were released and you were not charged. Please try again.',
        );
    }
}
