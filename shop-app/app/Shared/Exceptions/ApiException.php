<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use Exception;


/**
 * Base class for every expected (domain / HTTP-level) failure.
 * The message is the RFC 9457 "detail". ProblemDetailsRenderer turns it into a problem document.
 */
class ApiException extends Exception
{
    public function __construct(
        string $message,
        public readonly int $status = 400,
        public readonly mixed $data = null,
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message);
    }

}
