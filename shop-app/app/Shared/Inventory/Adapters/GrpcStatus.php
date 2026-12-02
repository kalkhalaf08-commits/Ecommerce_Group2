<?php

declare(strict_types=1);

namespace App\Shared\Inventory\Adapters;

/** gRPC status codes (https://grpc.github.io/grpc/core/md_doc_statuscodes.html). */
final class GrpcStatus
{
    public const OK = 0;
    public const INVALID_ARGUMENT = 3;
    public const DEADLINE_EXCEEDED = 4;
    public const NOT_FOUND = 5;
    public const RESOURCE_EXHAUSTED = 8;
    public const FAILED_PRECONDITION = 9;
    public const UNAVAILABLE = 14;
}
