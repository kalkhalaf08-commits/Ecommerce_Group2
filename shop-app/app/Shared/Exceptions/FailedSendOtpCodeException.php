<?php

namespace App\Shared\Exceptions;

use App\Shared\Exceptions\ApiException;

class FailedSendOtpCodeException extends ApiException
{

    public function __construct($message = 'Failed to send verification code. Please try again later.', $errorCode = 'FAILED_SEND_OTP_CODE')
    {
        parent::__construct($message, 500, null, $errorCode);
    }
}
