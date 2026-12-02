<?php

declare(strict_types=1);

namespace App\Modules\Products\DTOs;
use App\Modules\Products\Http\Requests\ChangeProductQtyRequest;
final class ChangeProductQtyDTO
{
    public function __construct(
        public readonly string $productId,
        public readonly int $quantity,

    ) {

    }

    public static function fromRequest(ChangeProductQtyRequest $request): self
    {
        return new self(
            productId: $request->route('id'),
            quantity: $request->input('quantity')
        );
    }
}
