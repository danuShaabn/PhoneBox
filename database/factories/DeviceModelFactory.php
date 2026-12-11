<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\DeviceModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceModel>
 */
class DeviceModelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'brand_id' => Brand::factory(),
            'name' => 'Phone '.fake()->unique()->numberBetween(1, 999),
        ];
    }
}
