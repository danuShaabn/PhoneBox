<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Pagini publice
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produse', [ProductController::class, 'index'])->name('products.index');
Route::get('/produse/{product:slug}', [ProductController::class, 'show'])->name('products.show');

// Coșul (în sesiune, merge și pentru vizitatori)
Route::get('/cos', [CartController::class, 'index'])->name('cart.index');
Route::post('/cos/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cos/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cos/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

// Autentificare (doar pentru vizitatori)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/inregistrare', [RegisterController::class, 'create'])->name('register');
    Route::post('/inregistrare', [RegisterController::class, 'store']);
});

// Pentru utilizatorii logați
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/parola', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/favorite', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorite/{product}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/comenzi', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/comenzi/{order}', [OrderController::class, 'show'])->name('orders.show');
});
