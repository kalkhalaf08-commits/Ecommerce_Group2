<?php

declare(strict_types=1);

namespace App\Modules\Users\Database\Seeders;

use App\Modules\Users\Enums\Role;
use App\Modules\Users\Models\User;
use Illuminate\Database\Seeder;

final class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin User',
            'phone' => '0985804229',
            'password' => '12345678',
            'role' => Role::ADMIN->value,
            'verified_at' => now(),
        ]);

        //$users = User::factory()->count(100000)->create();
        // echo "Seeding " . count($users) . " users...\n";
        // User::insert($users);

        User::factory()->create([
            'name' => 'Customer User',
            'phone' => '0985804221',
            'password' => '12345678',
            'role' => Role::CUSTOMER->value,
            'verified_at' => now(),
        ]);

    }
}
