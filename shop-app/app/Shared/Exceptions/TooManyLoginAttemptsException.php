<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

final class TooManyLoginAttemptsException extends ApiException
{
    public function __construct(int $retryAfterSeconds)
    {
        parent::__construct(
            'too-many-login-attempts',
            'Too Many Login Attempts',
            429,
            sprintf('Too many failed login attempts. Try again in %d second(s).', $retryAfterSeconds),
            ['retry_after_seconds' => $retryAfterSeconds],
            ['Retry-After' => (string) $retryAfterSeconds],
        );
    }
}
