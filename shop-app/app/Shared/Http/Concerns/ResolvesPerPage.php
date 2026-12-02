<?php

declare(strict_types=1);

namespace App\Shared\Http\Concerns;

/** For FormRequests that accept ?per_page=. Clamps the value to the configured maximum. */
trait ResolvesPerPage
{
    public function perPage(): int
    {
        $max = (int) config('shop.pagination.max');
        $default = (int) config('shop.pagination.default');

        return max(1, min($max, (int) ($this->input('per_page') ?: $default)));
    }
}
