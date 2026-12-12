<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Favorites/Index', [
            // cele adăugate recent primele
            'products' => $request->user()
                ->favorites()
                ->with('brand', 'category')
                ->orderByPivot('created_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Adaugă produsul la favorite sau îl scoate, dacă era deja acolo.
     * Vizitatorii nu ajung aici: middleware-ul `auth` îi trimite la login.
     */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $result = $request->user()->favorites()->toggle($product->id);

        $message = count($result['attached']) > 0
            ? __('Adăugat la favorite')
            : __('Scos din favorite');

        return back()->with('success', $message);
    }
}
