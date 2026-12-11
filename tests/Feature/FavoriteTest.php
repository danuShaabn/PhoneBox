<?php

use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('un vizitator nu poate da toggle la favorite și e trimis la login', function () {
    $product = Product::factory()->create();

    $this->post("/favorite/{$product->id}")->assertRedirect('/login');

    $this->assertDatabaseCount('favorites', 0);
});

test('un vizitator care deschide favoritele e trimis la login', function () {
    $this->get('/favorite')->assertRedirect('/login');
});

test('un utilizator logat adaugă un produs la favorite, iar a doua apăsare îl scoate', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->post("/favorite/{$product->id}")
        ->assertSessionHas('success', 'Adăugat la favorite');
    expect($user->favorites()->pluck('products.id')->all())->toBe([$product->id]);

    $this->actingAs($user)
        ->post("/favorite/{$product->id}")
        ->assertSessionHas('success', 'Scos din favorite');
    expect($user->favorites()->count())->toBe(0);
});

test('favoriteIds din shared props conține produsele favorite', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $user->favorites()->attach($product);

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('favoriteIds', [$product->id]));
});

test('favoriteIds e gol pentru vizitatori', function () {
    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('favoriteIds', []));
});

test('pagina de favorite arată doar produsele utilizatorului', function () {
    $user = User::factory()->create();
    $mine = Product::factory()->create();
    $other = Product::factory()->create();
    $user->favorites()->attach($mine);
    User::factory()->create()->favorites()->attach($other);

    $this->actingAs($user)
        ->get('/favorite')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Favorites/Index')
            ->has('products', 1)
            ->where('products.0.id', $mine->id));
});
