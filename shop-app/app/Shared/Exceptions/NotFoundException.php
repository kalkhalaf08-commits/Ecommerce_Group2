<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class NotFoundException extends ApiException
{

    public function __construct($message = 'Not found exception', $errorCode = 'not_found_exception')
    {
        parent::__construct($message, 404, null, $errorCode);
    }
}
