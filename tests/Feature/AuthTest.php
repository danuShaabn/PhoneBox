<?php

use App\Models\User;

test('un vizitator se poate înregistra', function () {
    $this->post('/inregistrare', [
        'name' => 'Maria Rusu',
        'email' => 'maria@example.com',
        'phone' => '069111222',
        'password' => 'parola123',
        'password_confirmation' => 'parola123',
    ])->assertRedirect('/');

    $this->assertAuthenticated();
    expect(User::where('email', 'maria@example.com')->first())
        ->phone->toBe('069111222')
        ->is_admin->toBeFalse();
});

test('înregistrarea nu poate crea un admin', function () {
    $this->post('/inregistrare', [
        'name' => 'Hacker',
        'email' => 'hacker@example.com',
        'password' => 'parola123',
        'password_confirmation' => 'parola123',
        'is_admin' => true,
    ]);

    expect(User::where('email', 'hacker@example.com')->first()->is_admin)->toBeFalse();
});

test('după parola corectă, utilizatorul NU e logat încă: trebuie codul de pe email', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/login/cod');

    $this->assertGuest();
    expect($user->fresh()->two_factor_code)->not->toBeNull();
});

test('un utilizator logat se poate deloga', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});

test('parola greșită dă eroare în română', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'gresit'])
        ->assertSessionHasErrors(['email' => 'Emailul sau parola nu sunt corecte.']);
    $this->assertGuest();
});

test('profilul cere autentificare', function () {
    $this->get('/profil')->assertRedirect('/login');
});

test('utilizatorul își poate actualiza profilul', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profil', ['name' => 'Nume Nou', 'email' => $user->email, 'phone' => '060000000'])
        ->assertSessionHasNoErrors();

    expect($user->fresh())->name->toBe('Nume Nou')->phone->toBe('060000000');
});
