<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $words = fake()->unique()->words(3);
        $name = ucfirst(is_array($words) ? implode(' ', $words) : $words);

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(100, 20000),
            'old_price' => null,
            'stock' => fake()->numberBetween(5, 50),
            'color' => null,
            'storage_gb' => null,
            'image' => null,
            'is_featured' => false,
        ];
    }

    /** Produs cu reducere: prețul vechi e cu 20% mai mare. */
    public function onSale(): static
    {
        return $this->state(fn (array $attributes) => [
            'old_price' => (int) round($attributes['price'] * 1.2),
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock' => 0]);
    }
}
