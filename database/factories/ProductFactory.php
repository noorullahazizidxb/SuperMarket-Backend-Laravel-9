<?php

namespace Database\Factories;

use App\Models\Product;
use App\Services\BarcodeService;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(4),
            'sale_price' => fake()->numberBetween(20, 500),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Product $product) => app(BarcodeService::class)->ensure($product));
    }
}
