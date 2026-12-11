<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** Datele valide ale formularului de checkout. */
function checkoutData(array $overrides = []): array
{
    return [
        'customer_name' => 'Ion Popescu',
        'phone' => '069123456',
        'address' => 'str. Ștefan cel Mare 1, ap. 5',
        'city' => 'Chișinău',
        'payment_method' => 'cash',
        'comment' => null,
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('un vizitator e trimis la login când deschide checkout-ul', function () {
    $this->get('/checkout')->assertRedirect('/login');
});

test('cu coșul gol, checkout-ul trimite la coș', function () {
    $this->actingAs($this->user)->get('/checkout')->assertRedirect('/cos');
});

test('checkout-ul se deschide când există produse în coș', function () {
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($this->user)->post("/cos/{$product->id}");

    $this->get('/checkout')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Checkout/Create')->has('lines', 1));
});

test('checkout cu date lipsă dă erori de validare în română', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->actingAs($this->user)->post("/cos/{$product->id}");

    $this->post('/checkout', [])
        ->assertSessionHasErrors([
            'customer_name' => 'Scrie numele persoanei care primește comanda.',
            'phone' => 'Scrie un număr de telefon, ca să te putem suna.',
            'address' => 'Scrie adresa de livrare.',
            'city' => 'Scrie orașul.',
            'payment_method' => 'Alege metoda de plată.',
        ]);

    expect(Order::count())->toBe(0);
});

test('metoda de plată trebuie să fie cash sau card', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->actingAs($this->user)->post("/cos/{$product->id}");

    $this->post('/checkout', checkoutData(['payment_method' => 'bitcoin']))
        ->assertSessionHasErrors('payment_method');
});

test('checkout cu date valide creează comanda, scade stocul și golește coșul', function () {
    $phone = Product::factory()->create(['name' => 'iPhone 16', 'price' => 900, 'stock' => 5]);
    $case = Product::factory()->create(['name' => 'Husă', 'price' => 200, 'stock' => 10]);

    $this->actingAs($this->user)->post("/cos/{$phone->id}", ['quantity' => 2]);
    $this->post("/cos/{$case->id}");

    $response = $this->post('/checkout', checkoutData(['payment_method' => 'card']));

    $order = Order::with('items')->sole();
    $response->assertRedirect("/comenzi/{$order->id}")
        ->assertSessionHas('success', 'Comanda a fost plasată');

    expect($order)
        ->user_id->toBe($this->user->id)
        ->status->toBe(OrderStatus::New)
        ->payment_method->toBe('card')
        ->subtotal->toBe(2000)
        ->shipping->toBe(0)
        ->total->toBe(2000)
        ->and($order->items)->toHaveCount(2)
        ->and($order->items->firstWhere('product_id', $phone->id))
        ->product_name->toBe('iPhone 16')
        ->price->toBe(900)
        ->quantity->toBe(2)
        ->and($phone->fresh()->stock)->toBe(3)
        ->and($case->fresh()->stock)->toBe(9)
        ->and(session('cart'))->toBeNull();
});

test('sub 1 000 lei comanda include livrarea de 50 lei', function () {
    $product = Product::factory()->create(['price' => 300, 'stock' => 5]);
    $this->actingAs($this->user)->post("/cos/{$product->id}");

    $this->post('/checkout', checkoutData());

    expect(Order::sole())->subtotal->toBe(300)->shipping->toBe(50)->total->toBe(350);
});

test('checkout cu cantitate mai mare decât stocul eșuează și nu schimbă nimic', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $this->actingAs($this->user)->post("/cos/{$product->id}", ['quantity' => 3]);

    // între timp, altcineva a cumpărat produsele și au rămas doar 2
    $product->update(['stock' => 2]);

    $this->post('/checkout', checkoutData())->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(2)
        ->and(session('cart'))->toBe([$product->id => 3]);
});
