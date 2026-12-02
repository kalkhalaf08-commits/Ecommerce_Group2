<?php
declare(strict_types=1);
namespace App\Modules\Users\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class OtpCode extends Model
{
    use HasUuids;
    protected $table = 'otp_codes';

    protected $fillable = ['phone', 'code_hash', 'expires_at', 'attempts', 'used_at', 'revoked_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at < now();
    }

    public function incrementAttempts(): void
    {
        $this->attempts++;
        $this->save();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function markAsUsed(): void
    {
        $this->used_at = now();
        $this->save();
    }

    public function markAsRevoked(): void
    {
        $this->revoked_at = now();
        $this->save();
    }
}
