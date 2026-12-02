<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class FailedVerifyPhoneException extends ApiException
{
    public function __construct($message = 'Failed to verify phone number.Please try again later.', $statusCode = 400, $errorCode = 'FAILED_VERIFY_PHONE')
    {
        parent::__construct($message, $statusCode, null, $errorCode);
    }
}
