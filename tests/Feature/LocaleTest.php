<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Mailer;
use Inertia\Testing\AssertableInertia as Assert;

test('limba implicită e româna, iar paginile primesc limba și lista de limbi', function () {
    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ro')
            ->has('locales.ro')
            ->has('locales.en')
            ->has('locales.ru'));
});

test('limba se alege după browser (Accept-Language) la prima vizită', function () {
    $this->withHeader('Accept-Language', 'ru-RU,ru;q=0.9')
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ru'));
});

test('utilizatorul își schimbă limba, iar alegerea se ține minte', function () {
    $this->post('/limba', ['locale' => 'en'])
        ->assertRedirect()
        ->assertCookie('locale', 'en', false);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('o limbă necunoscută e respinsă', function () {
    $this->post('/limba', ['locale' => 'de'])->assertSessionHasErrors('locale');
});

test('pentru un utilizator logat, limba se salvează și în cont', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/limba', ['locale' => 'ru']);

    expect($user->fresh()->locale)->toBe('ru');
});

test('mesajele de pe server vin în limba aleasă', function () {
    $product = Product::factory()->create(['stock' => 5]);

    $this->post('/limba', ['locale' => 'en']);
    $this->post("/cos/{$product->id}")->assertSessionHas('success', 'Added to cart');

    $this->post('/limba', ['locale' => 'ru']);
    $this->post("/cos/{$product->id}", ['quantity' => 99])
        ->assertSessionHas('error', 'В наличии только 5 шт.');
});

test('validarea vine în rusă', function () {
    $this->post('/limba', ['locale' => 'ru']);

    $this->post('/login', [])->assertSessionHasErrors(['email' => 'Поле email обязательно.']);
});

test('emailul despre comandă pleacă în limba clientului, nu a adminului', function () {
    $subjects = [];
    $this->mock(Mailer::class, function ($mock) use (&$subjects) {
        $mock->makePartial();
        $mock->shouldReceive('send')->andReturnUsing(function ($to, $subject) use (&$subjects) {
            $subjects[] = $subject;

            return true;
        });
    });

    $client = User::factory()->create(['locale' => 'ru']);
    $order = Order::factory()->for($client)->create();

    // adminul folosește site-ul în engleză
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']))
        ->withHeader('Accept-Language', 'en')
        ->patch("/admin/comenzi/{$order->id}", ['status' => 'confirmed']);

    expect($subjects)->toBe(["Заказ №{$order->id}: Подтверждён"]);
});

test('și pagina 404 apare în limba aleasă', function () {
    $this->withUnencryptedCookie('locale', 'ru')
        ->get('/produse/nu-exista')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('locale', 'ru'));
});
