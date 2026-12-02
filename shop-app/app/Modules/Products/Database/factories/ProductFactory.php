<?php

namespace App\Modules\Products\Database\factories;

use App\Modules\Products\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        return [
            'sku' => strtoupper(fake()->unique()->bothify('SKU-????-####')),
            'name' => $name,
            'category_id' => \App\Modules\Products\Models\Category::inRandomOrder()->first()->id,
            'slug' => str($name)->slug(),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 1, 500),
            'is_active' => fake()->boolean(80),
        ];
    }
}
