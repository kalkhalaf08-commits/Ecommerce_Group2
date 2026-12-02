<?php

declare(strict_types=1);

namespace App\Modules\Users\Models;

use App\Modules\Users\Enums\Role;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use App\Modules\Users\Database\factories\UserFactory;
use App\Models\File;
class User extends Authenticatable implements JWTSubject
{
    use HasFactory, HasUuids;

    protected $table = 'users';

    protected $fillable = ['name', 'phone', 'email', 'password', 'role', 'verified_at'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }


    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role->value,
        ];
    }

    public function refreshTokens()
    {
        return $this->hasMany(RefreshToken::class);
    }



    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    protected static function newFactory()
    {
        return UserFactory::new();
    }

    public function image()
    {
        return $this->morphOne(File::class, 'owner');
    }
}
