<?php

use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('adăugarea în coș crește cartCount', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $this->post("/cos/{$product->id}", ['quantity' => 2])
        ->assertSessionHas('success', 'Adăugat în coș');

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('cartCount', 2));
});

test('adăugarea aceluiași produs de două ori adună cantitățile', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $this->post("/cos/{$product->id}");
    $this->post("/cos/{$product->id}", ['quantity' => 3]);

    expect(session('cart'))->toBe([$product->id => 4]);
});

test('cantitatea se poate actualiza', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $this->post("/cos/{$product->id}");

    $this->patch("/cos/{$product->id}", ['quantity' => 5])->assertSessionHasNoErrors();

    expect(session('cart'))->toBe([$product->id => 5]);
});

test('produsul se poate scoate din coș', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $this->post("/cos/{$product->id}");

    $this->delete("/cos/{$product->id}")
        ->assertSessionHas('success', 'Produsul a fost scos din coș');

    expect(session('cart'))->toBe([]);
});

test('cantitatea nu poate depăși stocul', function () {
    $product = Product::factory()->create(['stock' => 3]);

    $this->post("/cos/{$product->id}", ['quantity' => 5])
        ->assertSessionHas('error', 'Avem doar 3 bucăți în stoc');

    expect(session('cart'))->toBe([$product->id => 3]);
});

test('un produs fără stoc nu poate fi adăugat', function () {
    $product = Product::factory()->outOfStock()->create();

    $this->post("/cos/{$product->id}")
        ->assertSessionHas('error', 'Produsul nu mai este în stoc');

    expect(session('cart', []))->toBe([]);
});

test('cantitatea zero sau negativă e respinsă', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $this->post("/cos/{$product->id}");

    $this->patch("/cos/{$product->id}", ['quantity' => 0])->assertSessionHasErrors('quantity');
});

test('sub 1 000 lei livrarea costă 50 lei', function () {
    $product = Product::factory()->create(['price' => 400, 'stock' => 10]);
    $this->post("/cos/{$product->id}", ['quantity' => 2]);

    $this->get('/cos')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->has('lines', 1)
            ->where('lines.0.line_total', 800)
            ->where('subtotal', 800)
            ->where('shipping', 50)
            ->where('total', 850));
});

test('de la 1 000 lei livrarea e gratuită', function () {
    $phone = Product::factory()->create(['price' => 900, 'stock' => 10]);
    $case = Product::factory()->create(['price' => 150, 'stock' => 10]);
    $this->post("/cos/{$phone->id}");
    $this->post("/cos/{$case->id}");

    $this->get('/cos')
        ->assertInertia(fn (Assert $page) => $page
            ->where('subtotal', 1050)
            ->where('shipping', 0)
            ->where('total', 1050));
});

test('coșul gol are totalul zero', function () {
    $this->get('/cos')
        ->assertInertia(fn (Assert $page) => $page
            ->has('lines', 0)
            ->where('shipping', 0)
            ->where('total', 0));
});
