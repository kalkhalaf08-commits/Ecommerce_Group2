<?php

namespace Database\Seeders;

use App\Modules\Orders\Database\Seeders\OrderSeeder;
use App\Modules\Products\Database\Seeders\CategorySeeder;
use App\Modules\Users\Database\Seeders\UserSeeder;
use Illuminate\Database\Seeder;
use App\Modules\Products\Database\Seeders\ProductSeeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
                UserSeeder::class,
                //CategorySeeder::class,
                //ProductSeeder::class,
            // OrderSeeder::class,
        ]);
    }
}
