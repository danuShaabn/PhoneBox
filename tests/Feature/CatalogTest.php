<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->phones = Category::factory()->create(['slug' => 'telefoane']);
    $this->apple = Brand::factory()->create(['slug' => 'apple']);
    $this->samsung = Brand::factory()->create(['slug' => 'samsung']);
});

/** Id-urile produselor din pagina de catalog. */
function catalogIds($response): array
{
    return collect($response->viewData('page')['props']['products']['data'])->pluck('id')->sort()->values()->all();
}

test('catalogul se deschide', function () {
    Product::factory()->count(3)->create();

    $this->get('/produse')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Index')
            ->has('products.data', 3));
});

test('filtrul după brand și preț maxim întoarce doar produsele potrivite', function () {
    $cheapApple = Product::factory()->create(['brand_id' => $this->apple->id, 'price' => 4000]);
    Product::factory()->create(['brand_id' => $this->apple->id, 'price' => 20000]);
    Product::factory()->create(['brand_id' => $this->samsung->id, 'price' => 3000]);

    $response = $this->get('/produse?brand=apple&max=5000');

    expect(catalogIds($response))->toBe([$cheapApple->id]);
});

test('filtrul acceptă mai multe branduri', function () {
    $apple = Product::factory()->create(['brand_id' => $this->apple->id]);
    $samsung = Product::factory()->create(['brand_id' => $this->samsung->id]);
    Product::factory()->create();

    $response = $this->get('/produse?brand[]=apple&brand[]=samsung');

    expect(catalogIds($response))->toBe([$apple->id, $samsung->id]);
});

test('filtrele de stoc, reducere și memorie funcționează', function () {
    $match = Product::factory()->onSale()->create(['stock' => 3, 'storage_gb' => 256]);
    Product::factory()->onSale()->outOfStock()->create(['storage_gb' => 256]);
    Product::factory()->create(['stock' => 3, 'storage_gb' => 256]);
    Product::factory()->onSale()->create(['stock' => 3, 'storage_gb' => 128]);

    $response = $this->get('/produse?in_stock=1&sale=1&storage[]=256');

    expect(catalogIds($response))->toBe([$match->id]);
});

test('filtrul de compatibilitate întoarce accesoriile pentru modelul ales', function () {
    $iphone = DeviceModel::factory()->create(['brand_id' => $this->apple->id]);
    $case = Product::factory()->create();
    $case->deviceModels()->attach($iphone);
    Product::factory()->create();

    $response = $this->get("/produse?model={$iphone->id}");

    expect(catalogIds($response))->toBe([$case->id]);
});

test('sortarea după preț crescător', function () {
    Product::factory()->create(['price' => 300]);
    Product::factory()->create(['price' => 100]);
    Product::factory()->create(['price' => 200]);

    $response = $this->get('/produse?sort=price_asc');
    $prices = collect($response->viewData('page')['props']['products']['data'])->pluck('price')->all();

    expect($prices)->toBe([100, 200, 300]);
});

test('parametrii invalizi sunt ignorați', function () {
    Product::factory()->count(2)->create();

    $this->get('/produse?sort=abc&max=xyz&storage[]=999')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 2)
            ->where('filters', []));
});

test('pagina produsului se deschide după slug', function () {
    $product = Product::factory()->create(['category_id' => $this->phones->id]);

    $this->get("/produse/{$product->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/Show')
            ->where('product.id', $product->id));
});

test('un produs inexistent dă 404', function () {
    $this->get('/produse/nu-exista')->assertNotFound();
});
