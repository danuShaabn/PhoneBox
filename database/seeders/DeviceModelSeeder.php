<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\DeviceModel;
use Illuminate\Database\Seeder;

class DeviceModelSeeder extends Seeder
{
    public function run(): void
    {
        $models = [
            'apple' => ['iPhone 15', 'iPhone 15 Pro', 'iPhone 16', 'iPhone 16 Pro'],
            'samsung' => ['Galaxy S24', 'Galaxy S24 Ultra', 'Galaxy A55'],
            'xiaomi' => ['Redmi Note 13', 'Redmi Note 13 Pro'],
            'google' => ['Pixel 8', 'Pixel 9'],
        ];

        foreach ($models as $brandSlug => $names) {
            $brand = Brand::where('slug', $brandSlug)->firstOrFail();

            foreach ($names as $name) {
                DeviceModel::create(['brand_id' => $brand->id, 'name' => $name]);
            }
        }
    }
}
