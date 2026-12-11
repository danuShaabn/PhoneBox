<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('o adresă inexistentă arată pagina de eroare în română (404)', function () {
    $this->get('/nu-exista-deloc')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

test('un produs inexistent arată tot pagina 404', function () {
    $this->get('/produse/telefon-inexistent')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error'));
});

test('un client pe /admin vede pagina 403 în română', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
});

test('după 5 încercări greșite de login apare un mesaj clar, nu o pagină de eroare', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'gresit']);
    }

    $this->from('/login')
        ->post('/login', ['email' => $user->email, 'password' => 'gresit'])
        ->assertRedirect('/login')
        ->assertSessionHas('error', 'Prea multe încercări. Așteaptă un minut și încearcă din nou.');
});
