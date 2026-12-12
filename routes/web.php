<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Pagini publice
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produse', [ProductController::class, 'index'])->name('products.index');
Route::get('/produse/{product:slug}', [ProductController::class, 'show'])->name('products.show');

// Limba site-ului (ro / en / ru)
Route::post('/limba', [LocaleController::class, 'update'])->name('locale.update');

// Pagini de informare
Route::get('/despre-noi', [PageController::class, 'about'])->name('about');
Route::get('/confidentialitate', [PageController::class, 'privacy'])->name('privacy');

// Coșul (în sesiune, merge și pentru vizitatori)
Route::get('/cos', [CartController::class, 'index'])->name('cart.index');
Route::post('/cos/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cos/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cos/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

// Autentificare (doar pentru vizitatori)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // limita de încercări e în LoginController (per email + IP); aici doar o plasă generală
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1');

    // pasul 2: codul primit pe email
    Route::get('/login/cod', [TwoFactorController::class, 'create'])->name('login.code');
    Route::post('/login/cod', [TwoFactorController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/login/cod/retrimite', [TwoFactorController::class, 'resend'])->name('login.code.resend');
    Route::get('/inregistrare', [RegisterController::class, 'create'])->name('register');
    Route::post('/inregistrare', [RegisterController::class, 'store']);
});

// Pentru utilizatorii logați
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/parola', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profil/notificari', [ProfileController::class, 'updateNotifications'])->name('profile.notifications');
    Route::post('/profil/notificari/test', [ProfileController::class, 'sendTestEmail'])
        ->middleware('throttle:3,1')
        ->name('profile.notifications.test');

    Route::get('/favorite', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorite/{product}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/comenzi', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/comenzi/{order}', [OrderController::class, 'show'])->name('orders.show');
});

// Administrare (doar pentru admini; pentru ceilalți paginile „nu există” — 404)
// fără „auth”: vizitatorii nu sunt trimiși la login, ci primesc 404 (vezi EnsureUserIsAdmin)
Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::resource('produse', Admin\ProductController::class)
        ->parameters(['produse' => 'product'])
        ->except('show')
        ->names('products');

    Route::resource('categorii', Admin\CategoryController::class)
        ->parameters(['categorii' => 'category'])
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('categories');

    Route::resource('branduri', Admin\BrandController::class)
        ->parameters(['branduri' => 'brand'])
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('brands');

    Route::resource('modele', Admin\DeviceModelController::class)
        ->parameters(['modele' => 'model'])
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('models');

    Route::get('/utilizatori', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/utilizatori/{user}', [Admin\UserController::class, 'show'])->name('users.show');

    Route::get('/comenzi', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/comenzi/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('/comenzi/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
});
