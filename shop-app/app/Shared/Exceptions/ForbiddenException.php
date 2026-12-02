<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

final class ForbiddenException extends ApiException
{
    public function __construct(string $message = 'You do not have permission to perform this action.')
    {
        parent::__construct(message: $message, status: 403);
    }
}
