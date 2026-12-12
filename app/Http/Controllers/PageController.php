<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

/** Paginile statice: Despre noi și Politica de confidențialitate. */
class PageController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('Pages/About', [
            // cifre reale din baza de date, nu numere inventate
            'stats' => [
                'products' => Product::count(),
                'brands' => Brand::count(),
                'categories' => Category::count(),
            ],
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('Pages/Privacy', [
            'sessionCookie' => config('session.cookie'),
            'sessionMinutes' => (int) config('session.lifetime'),
        ]);
    }
}
