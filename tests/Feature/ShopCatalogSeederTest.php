<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ShopCatalogSeeder;
use Illuminate\Support\Facades\Storage;

test('shop catalog can be seeded without demo accounts', function () {
    Storage::fake('public');

    $this->seed(ShopCatalogSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Category::query()->count())->toBeGreaterThan(0)
        ->and(Product::query()->count())->toBeGreaterThan(0);
});
