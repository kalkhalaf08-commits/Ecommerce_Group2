<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class InvalidArgumentException extends ApiException
{

    public function __construct($message = 'Invalid argument', $errorCode = 'invalid_argument')
    {
        parent::__construct($message, 400, null, $errorCode);
    }
}
