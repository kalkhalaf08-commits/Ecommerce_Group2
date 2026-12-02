<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class ConflictException extends ApiException
{

    public function __construct($message = 'Conflict exception', $errorCode = 'conflict')
    {
        parent::__construct($message, 409, null, $errorCode);
    }
}
