<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use Illuminate\Mail\Mailable;

/** بريد يصل إلى الزبون بعد أن ينتهي العامل من معالجة تغيّر حالة طلبه. */
final class OrderStatusMail extends Mailable
{
    public function __construct(public readonly string $orderNumber, public readonly string $status)
    {
    }

    public function build(): static
    {
        $html = sprintf(
            '<h2>Order update</h2><p>Order <strong>#%s</strong> is now: <strong>%s</strong>.</p>',
            e($this->orderNumber),
            e($this->status),
        );

        return $this->subject(sprintf('Order #%s: %s', $this->orderNumber, $this->status))->html($html);
    }
}
