<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

final class UnauthorizedException extends ApiException
{
    public function __construct($message = 'Invalid or expired token. Please log in again.')
    {
        parent::__construct(
            $message,
            401
        );
    }
}
