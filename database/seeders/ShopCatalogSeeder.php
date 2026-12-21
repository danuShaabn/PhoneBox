<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ShopCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            BrandSeeder::class,
            DeviceModelSeeder::class,
            ProductSeeder::class,
        ]);
    }
}
