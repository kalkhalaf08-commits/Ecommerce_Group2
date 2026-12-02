<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

final class ResourceNotFoundException extends ApiException
{
    public function __construct(string $resource, int|string $id)
    {
        parent::__construct(
            'resource-not-found',
            404
        );
    }
}
