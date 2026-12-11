<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('un utilizator își vede comanda', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create();

    $this->actingAs($order->user)
        ->get("/comenzi/{$order->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Show')
            ->where('order.id', $order->id)
            ->where('order.status_label', 'Nouă')
            ->has('order.items', 1));
});

test('un utilizator nu poate vedea comanda altui utilizator (404, ca să nu afle că există)', function () {
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get("/comenzi/{$order->id}")
        ->assertNotFound();
});

test('lista „Comenzile mele” conține doar comenzile utilizatorului', function () {
    $user = User::factory()->create();
    $mine = Order::factory()->for($user)->create();
    Order::factory()->create();

    $this->actingAs($user)
        ->get('/comenzi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Index')
            ->has('orders', 1)
            ->where('orders.0.id', $mine->id));
});

test('vizitatorii sunt trimiși la login de pe paginile de comenzi', function () {
    $order = Order::factory()->create();

    $this->get('/comenzi')->assertRedirect('/login');
    $this->get("/comenzi/{$order->id}")->assertRedirect('/login');
});
