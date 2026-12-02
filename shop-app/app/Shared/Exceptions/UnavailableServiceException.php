<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class UnavailableServiceException extends ApiException
{

    public function __construct($message = 'Service is currently unavailable. Please try again later.', $errorCode = 'unavailable_service')
    {
        parent::__construct($message, 503, null, 'unavailable_service');
    }
}
