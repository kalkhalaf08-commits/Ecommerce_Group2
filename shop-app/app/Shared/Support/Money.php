<?php

declare(strict_types=1);

namespace App\Shared\Support;

/** Money is computed in integer cents to avoid floating point drift, then formatted for DECIMAL columns. */
final class Money
{
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
