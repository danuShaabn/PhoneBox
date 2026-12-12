<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Mailer;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Înlocuiește Mailer-ul cu unul fals care ține minte emailurile trimise.
 * Întoarce o listă (prin referință) cu [to, subject, view, data] pentru fiecare email.
 */
function fakeMailer(): ArrayObject
{
    $sent = new ArrayObject;

    test()->mock(Mailer::class, function ($mock) use ($sent) {
        // parțial: sendTo() rulează real (alege limba), doar send() e interceptat
        $mock->makePartial();
        $mock->shouldReceive('send')->andReturnUsing(function ($to, $subject, $view, $data = []) use ($sent) {
            $sent[] = compact('to', 'subject', 'view', 'data');

            return true;
        });
    });

    return $sent;
}

/** Face pasul 1 al login-ului și întoarce codul trimis pe email. */
function loginStepOne(User $user, ArrayObject $sent): string
{
    test()->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/login/cod');

    return $sent[count($sent) - 1]['data']['code'];
}

// --- 2FA ---

test('login complet: parola, apoi codul de pe email', function () {
    $sent = fakeMailer();
    $user = User::factory()->create(['email' => 'ion@gmail.com']);

    $code = loginStepOne($user, $sent);

    expect($sent[0]['to'])->toBe('ion@gmail.com')->and($code)->toMatch('/^\d{6}$/');

    $this->get('/login/cod')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/TwoFactor')
            ->where('email', 'i***@gmail.com'));

    $this->post('/login/cod', ['code' => $code])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

test('codul se păstrează doar ca hash și nu poate fi folosit de două ori', function () {
    $sent = fakeMailer();
    $user = User::factory()->create();

    $code = loginStepOne($user, $sent);
    expect($user->fresh()->two_factor_code)->not->toBe($code);

    $this->post('/login/cod', ['code' => $code]);
    $this->post('/logout');

    // a doua oară, același cod nu mai merge (nu mai există o sesiune de login în pasul 2)
    $this->post('/login/cod', ['code' => $code])->assertRedirect('/login');
    $this->assertGuest();
});

test('după 5 coduri greșite, codul nu mai e acceptat nici dacă e corect', function () {
    $sent = fakeMailer();
    $user = User::factory()->create();
    $code = loginStepOne($user, $sent);
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $attempt) {
        $this->post('/login/cod', ['code' => $wrong])->assertSessionHasErrors('code');
    }

    $this->post('/login/cod', ['code' => $code])
        ->assertSessionHasErrors(['code' => 'Prea multe coduri greșite. Cere un cod nou.']);
    $this->assertGuest();
});

test('un cod expirat nu mai e acceptat', function () {
    $sent = fakeMailer();
    $user = User::factory()->create();
    $code = loginStepOne($user, $sent);

    $this->travel(11)->minutes();

    $this->post('/login/cod', ['code' => $code])
        ->assertSessionHasErrors(['code' => 'Codul a expirat. Cere un cod nou.']);
    $this->assertGuest();
});

test('un cod nou se poate cere cel mult o dată pe minut', function () {
    $sent = fakeMailer();
    $user = User::factory()->create();
    loginStepOne($user, $sent);

    $this->post('/login/cod/retrimite')->assertSessionHas('success');
    $this->post('/login/cod/retrimite')->assertSessionHas('error');

    expect($sent)->toHaveCount(2); // login + o singură retrimitere
});

test('pagina codului nu se deschide fără pasul 1', function () {
    $this->get('/login/cod')->assertRedirect('/login');
    $this->post('/login/cod', ['code' => '123456'])->assertRedirect('/login');
});

// --- limita de încercări la login ---

test('după 5 parole greșite, login-ul e blocat temporar (chiar și cu parola corectă)', function () {
    fakeMailer();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'gresit'])
            ->assertSessionHasErrors(['email' => 'Emailul sau parola nu sunt corecte.']);
    }

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toStartWith('Prea multe încercări greșite');
    expect($user->fresh()->two_factor_code)->toBeNull(); // nu s-a trimis niciun cod
});

// --- mass assignment: utilizatorul schimbă doar câmpurile lui ---

test('profilul și notificările ignoră câmpurile nepermise (is_admin, codul 2FA)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profil', [
        'name' => 'Ion',
        'email' => $user->email,
        'is_admin' => true,
        'two_factor_code' => 'x',
    ]);

    $this->actingAs($user)->put('/profil/notificari', [
        'notification_email' => 'ion@gmail.com',
        'notify_orders' => false,
        'is_admin' => true,
    ]);

    expect($user->fresh())
        ->name->toBe('Ion')
        ->notification_email->toBe('ion@gmail.com')
        ->notify_orders->toBeFalse()
        ->is_admin->toBeFalse()
        ->two_factor_code->toBeNull();
});

test('o comandă nu poate fi atribuită altui utilizator din formular', function () {
    $other = User::factory()->create();
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($user)->post("/cos/{$product->id}");
    $this->post('/checkout', [
        'customer_name' => 'Ion',
        'phone' => '069123456',
        'address' => 'str. Test 1',
        'city' => 'Chișinău',
        'payment_method' => 'cash',
        'user_id' => $other->id,
        'status' => 'delivered',
        'total' => 1,
    ]);

    expect(Order::sole())
        ->user_id->toBe($user->id)
        ->status->value->toBe('new')
        ->total->not->toBe(1);
});

// --- datele trimise în pagini (JSON) ---

test('datele utilizatorului din fiecare pagină conțin doar ce se afișează', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_admin' => false,
            ]));
});

test('la comanda din admin se trimite doar numele și emailul clientului', function () {
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get("/admin/comenzi/{$order->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->has('order.user', fn (Assert $user) => $user
                ->hasAll(['id', 'name', 'email'])
                ->missing('password')
                ->missing('is_admin')
                ->missing('two_factor_code')));
});

// --- SQL injection ---

test('textul de tip SQL din căutare e tratat ca text simplu', function () {
    Product::factory()->count(3)->create();

    foreach (["' OR 1=1 --", '%', '_', '1; DROP TABLE products; --', '\\'] as $attempt) {
        $this->get('/produse?q='.urlencode($attempt))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
    }

    expect(Product::count())->toBe(3);
});

test('filtrele invalide (inclusiv SQL) sunt ignorate, nu ajung în interogare', function () {
    Product::factory()->count(2)->create();

    $this->get('/produse?sort=price;DROP TABLE products&category=x\' OR 1=1&model=1 OR 1=1')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 2)->where('filters', []));
});

// --- XSS: textul utilizatorului rămâne text ---

test('un comentariu cu HTML sau script e salvat și trimis ca text simplu', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);
    $script = 'Salut <script>alert("x")</script><b>bold</b>';

    $this->actingAs($user)->post("/cos/{$product->id}");
    $this->post('/checkout', [
        'customer_name' => $script,
        'phone' => '069123456',
        'address' => 'str. Test 1',
        'city' => 'Chișinău',
        'payment_method' => 'cash',
        'comment' => $script,
    ]);

    $order = Order::sole();
    expect($order->comment)->toBe($script);

    // Inertia pune datele paginii în HTML cu „<” transformat în \u003C (JSON_HEX_TAG),
    // deci textul nu poate închide blocul de date și nu rulează; Vue îl afișează apoi ca text
    $html = $this->get("/comenzi/{$order->id}")->getContent();
    expect($html)->not->toContain('<script>alert')
        ->and($html)->toContain('\u003Cscript\u003Ealert');
});

test('în emailuri, textul utilizatorului e escapat', function () {
    $order = Order::factory()->create(['customer_name' => '<script>alert(1)</script>']);
    OrderItem::factory()->for($order)->create(['product_name' => '<img src=x onerror=alert(1)>']);

    $html = view('emails.order-placed', ['order' => $order->load('items')])->render();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->not->toContain('<img src=x')
        ->and($html)->toContain('&lt;script&gt;');
});

// --- headere și admin ascuns ---

test('paginile au headerele de securitate', function () {
    $this->get('/')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('paginile de admin nu sunt indexate de motoarele de căutare', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

// --- notificări pe email ---

test('clientul primește email la plasarea comenzii și la schimbarea statusului', function () {
    $sent = fakeMailer();
    $user = User::factory()->create(['notification_email' => 'client@gmail.com']);
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($user)->post("/cos/{$product->id}");
    $this->post('/checkout', [
        'customer_name' => 'Ion',
        'phone' => '069123456',
        'address' => 'str. Test 1',
        'city' => 'Chișinău',
        'payment_method' => 'cash',
    ]);
    $order = Order::sole();

    $this->actingAs(User::factory()->admin()->create())
        ->patch("/admin/comenzi/{$order->id}", ['status' => 'confirmed']);

    expect(collect($sent)->pluck('view')->all())->toBe(['order-placed', 'order-status'])
        ->and(collect($sent)->pluck('to')->unique()->all())->toBe(['client@gmail.com']);
});

test('fără acordul clientului nu se trimit emailuri despre comenzi', function () {
    $sent = fakeMailer();
    $user = User::factory()->create(['notify_orders' => false]);
    $product = Product::factory()->create(['stock' => 5]);

    $this->actingAs($user)->post("/cos/{$product->id}");
    $this->post('/checkout', [
        'customer_name' => 'Ion',
        'phone' => '069123456',
        'address' => 'str. Test 1',
        'city' => 'Chișinău',
        'payment_method' => 'cash',
    ]);

    expect($sent)->toHaveCount(0);
});
