<?php

namespace App\Modules\Users\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class RefreshToken extends Model
{
    use HasUuids;
    protected $table = 'refresh_tokens';

    protected $fillable = ['user_id', 'token_hash', 'fcm_token', 'user_agent', 'ip_address', 'expires_at', 'revoked_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }

    public function isRevoked(): bool
    {
        return !is_null($this->revoked_at);
    }

    public function revoke(): void
    {
        $this->revoked_at = now();
        $this->save();
    }

    public function isValid(): bool
    {
        return !($this->isExpired() || $this->isRevoked());
    }
}
