<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Testing\Fluent\Concerns\Has;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class PasswordResetToken extends Model
{
    use HasUuids;
    protected $table = 'password_reset_tokens';

    protected $fillable = ['user_id', 'reset_token_hash', 'expires_at', 'used_at', 'revoked_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
