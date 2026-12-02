<?php

declare(strict_types=1);

namespace App\Modules\Orders\DTOs;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Http\Requests\UpdateOrderStatusRequest;
final class UpdateOrderStatusDTO
{
    private function __construct(public readonly int $orderNumber, public readonly OrderStatus $status)
    {
    }
    public static function fromRequest(UpdateOrderStatusRequest $request): self
    {
        return new self(
            orderNumber: (int) $request->route('order_number'),
            status: $request->status(),
        );
    }
}
