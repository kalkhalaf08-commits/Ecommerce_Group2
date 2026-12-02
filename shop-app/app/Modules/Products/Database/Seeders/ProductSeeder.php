<?php

declare(strict_types=1);

namespace App\Modules\Products\Database\Seeders;

use App\Modules\Products\Models\Product;
use Illuminate\Database\Seeder;

final class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::factory()->count(100000)->create();
    }
}
