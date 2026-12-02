<?php

declare(strict_types=1);

namespace App\Modules\Orders\Events;

use App\Modules\Orders\DTOs\OrderPlacedPayload;
use Illuminate\Foundation\Events\Dispatchable;

/** Observer pattern: Orders announces the fact; other modules decide what to do about it. */
final class OrderPlacedEvent
{
    use Dispatchable;

    public function __construct(public readonly OrderPlacedPayload $payload)
    {
    }
}
