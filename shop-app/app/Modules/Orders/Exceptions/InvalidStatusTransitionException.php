<?php

declare(strict_types=1);

namespace App\Modules\Orders\Exceptions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Shared\Exceptions\ApiException;

final class InvalidStatusTransitionException extends ApiException
{
    public function __construct(
        private readonly OrderStatus $current,
        private readonly OrderStatus $target
    ) {
        parent::__construct(
            message: "Invalid status transition from {$current->value} to {$target->value}.",
            status: 400
        );
    }

}
