<?php

declare(strict_types=1);

namespace App\Modules\Products\Database\Seeders;

use App\Modules\Products\Models\Category;
use Illuminate\Database\Seeder;

final class CategorySeeder extends Seeder
{
    public function run(): void
    {
        Category::factory()->count(1000)->create();
    }
}
