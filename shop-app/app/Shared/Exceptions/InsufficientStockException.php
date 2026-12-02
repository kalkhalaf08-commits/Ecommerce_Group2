<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class InsufficientStockException extends ApiException
{

    public function __construct($message = 'Insufficient stock exception', $errorCode = 'insufficient_stock')
    {
        parent::__construct($message, 400, null, $errorCode);
    }
}
