<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                // trimitem în Vue doar câmpurile de care avem nevoie
                'user' => $request->user()?->only('name', 'email', 'phone', 'is_admin'),
            ],
            // numărul de bucăți din coș, pentru iconița din navbar
            'cartCount' => fn () => app(CartService::class)->count(),
            // id-urile produselor favorite, ca ❤ să apară plin pe carduri (gol pentru vizitatori)
            'favoriteIds' => fn () => $request->user()
                ? $request->user()->favorites()->pluck('products.id')
                : [],
            // limba curentă și limbile disponibile (pentru traduceri și selector)
            'locale' => app()->getLocale(),
            'locales' => config('locales'),
            // datele de contact ale magazinului (footer, Despre noi), din config/shop.php
            'shop' => config('shop'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
