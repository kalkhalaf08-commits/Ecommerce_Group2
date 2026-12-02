<?php

declare(strict_types=1);

namespace App\Modules\Users\Enums;

enum Role: string
{
    case CUSTOMER = 'customer';
    case ADMIN = 'admin';

    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn(self $role) => $role->value, self::cases());
    }
}
