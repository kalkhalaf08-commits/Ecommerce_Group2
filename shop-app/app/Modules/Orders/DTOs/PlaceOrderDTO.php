<?php

declare(strict_types=1);

namespace App\Modules\Orders\DTOs;
use App\Modules\Orders\Http\Requests\PlaceOrderRequest;
final class PlaceOrderDTO
{
    private function __construct(public readonly array $orderItems)
    {
    }
    public static function fromRequest(PlaceOrderRequest $request): self
    {
        $orderItems = [];
        foreach ($request->validated('items') as $item) {
            $orderItems[] = [
                'product_id' => $item['product_id'],
                'quantity' => (int) $item['quantity'],
            ];
        }
        return new self($orderItems);
    }
}
