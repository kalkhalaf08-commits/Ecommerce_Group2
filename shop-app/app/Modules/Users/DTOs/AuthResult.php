<?php

declare(strict_types=1);

namespace App\Modules\Users\DTOs;

use App\Modules\Users\Models\User;

final class AuthResult
{
    public function __construct(
        public readonly User $user,
        public readonly IssuedToken $access,
        public readonly IssuedToken $refresh,
    ) {
    }
}
