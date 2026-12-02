<?php

namespace App\Modules\Users\Database\factories;

use App\Modules\Users\Enums\Role;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '09' . fake()->unique(false)->numerify('########'),
            'password' => hash('sha256', '12345678'),
            'role' => Role::CUSTOMER->value,
            'verified_at' => now()->subDays(fake()->numberBetween(1, 10000)),
        ];
    }
}
