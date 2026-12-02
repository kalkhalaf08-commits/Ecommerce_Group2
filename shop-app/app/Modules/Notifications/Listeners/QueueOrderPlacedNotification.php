<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Jobs\SendOrderPlacedNotificationJob;
use App\Modules\Orders\Events\OrderPlacedEvent;

/**
 * Observer: reacts to OrderPlacedEvent by pushing the slow work (e-mail) to the RabbitMQ queue
 * and returning immediately, so the HTTP request can answer 202 Accepted without waiting.
 */
final class QueueOrderPlacedNotification
{
    public function handle(OrderPlacedEvent $event): void
    {
        SendOrderPlacedNotificationJob::dispatch($event->payload->toArray());
    }
}
