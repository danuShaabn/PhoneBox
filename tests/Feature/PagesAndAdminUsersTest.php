<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// --- Despre noi și Confidențialitate ---

test('pagina Despre noi arată cifre reale și datele magazinului', function () {
    Product::factory()->count(3)->create();

    $this->get('/despre-noi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pages/About')
            ->where('stats.products', 3)
            ->has('shop.address')
            ->has('shop.lat')
            ->has('shop.hours', 3));
});

test('politica de confidențialitate se deschide și numește cookie-ul de sesiune', function () {
    $this->get('/confidentialitate')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pages/Privacy')
            ->where('sessionCookie', config('session.cookie')));
});

// --- Admin: utilizatori ---

test('lista de utilizatori e doar pentru admin (404 pentru ceilalți)', function () {
    $this->get('/admin/utilizatori')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/admin/utilizatori')->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get('/admin/utilizatori')->assertOk();
});

test('lista de utilizatori trimite doar coloanele afișate, cu numărul și totalul comenzilor', function () {
    $client = User::factory()->create(['name' => 'Maria Rusu']);
    Order::factory()->for($client)->create(['total' => 500]);
    Order::factory()->for($client)->create(['total' => 300, 'status' => OrderStatus::Cancelled]);

    $this->actingAs(User::factory()->admin()->create([
        'name' => 'Admin Test',
        'email' => 'admin-test@example.test',
    ]))
        ->get('/admin/utilizatori?q=Maria')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Maria Rusu')
            ->where('users.data.0.orders_count', 2)
            ->where('users.data.0.orders_total', fn ($total) => (int) $total === 500) // fără cea anulată
            ->has('users.data.0', fn (Assert $user) => $user
                ->hasAll(['id', 'name', 'email', 'phone', 'is_admin', 'created_at', 'orders_count', 'orders_total'])
                ->missing('password')
                ->missing('remember_token')
                ->missing('two_factor_code')
                ->missing('notification_email')));
});

test('căutarea de utilizatori tratează % ca text', function () {
    User::factory()->count(3)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/utilizatori?q=%25')
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 0));
});

test('pagina unui utilizator arată comenzile lui și doar datele afișate', function () {
    $client = User::factory()->create();
    Order::factory()->for($client)->count(2)->create();
    Order::factory()->create(); // comanda altcuiva nu apare

    $this->actingAs(User::factory()->admin()->create())
        ->get("/admin/utilizatori/{$client->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Show')
            ->has('orders', 2)
            ->has('user', fn (Assert $user) => $user
                ->hasAll(['id', 'name', 'email', 'phone', 'is_admin', 'created_at'])
                ->missing('password')));
});
