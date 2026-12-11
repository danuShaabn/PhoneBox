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

test('un client pe /admin vede pagina 404 în română', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});
