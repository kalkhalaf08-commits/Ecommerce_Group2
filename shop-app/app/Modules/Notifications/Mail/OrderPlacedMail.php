<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Modules\Orders\DTOs\OrderPlacedPayload;
use Illuminate\Mail\Mailable;

final class OrderPlacedMail extends Mailable
{
    public function __construct(public readonly OrderPlacedPayload $order)
    {
    }

    public function build(): static
    {
        $o = $this->order;

        // The order id is a UUID string: formatting it with %d turned every id into "1" (the digits before the
        // first letter), so every e-mail said "Order #1". Use the real order number (fallback: short id).
        $label = $o->orderNumber > 0 ? (string) $o->orderNumber : substr($o->orderId, 0, 8);

        $html = sprintf(
            '<h2>Thank you for your order, %s!</h2>'
            . '<p>Order <strong>#%s</strong> was received on %s.</p>'
            . '<p>Items: %d &middot; Total: <strong>%s</strong></p>'
            . '<p>We will keep you posted as it progresses.</p>',
            e($o->customerName),
            e($label),
            e($o->placedAt),
            $o->itemCount,
            e($o->totalAmount),
        );

        return $this->subject(sprintf('Order #%s received', $label))->html($html);
    }
}
