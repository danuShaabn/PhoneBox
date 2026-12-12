<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(CartService $cart): Response
    {
        return Inertia::render('Cart/Index', [
            'lines' => $cart->lines(),
            'subtotal' => $cart->subtotal(),
            'shipping' => $cart->shipping(),
            'total' => $cart->total(),
            'freeShippingFrom' => CartService::FREE_SHIPPING_FROM,
            'shippingCost' => CartService::SHIPPING_COST,
        ]);
    }

    public function store(Request $request, Product $product, CartService $cart): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        if ($product->stock === 0) {
            return back()->with('error', __('Produsul nu mai este în stoc'));
        }

        $wanted = ($cart->items()[$product->id] ?? 0) + ($data['quantity'] ?? 1);
        $quantity = $cart->add($product, $data['quantity'] ?? 1);

        if ($quantity < $wanted) {
            return back()->with('error', __('Avem doar :count bucăți în stoc', ['count' => $product->stock]));
        }

        return back()->with('success', __('Adăugat în coș'));
    }

    public function update(Request $request, Product $product, CartService $cart): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $quantity = $cart->update($product, $data['quantity']);

        if ($quantity === 0) {
            return back()->with('error', __('Produsul nu mai este în stoc și a fost scos din coș'));
        }

        if ($quantity < $data['quantity']) {
            return back()->with('error', __('Avem doar :count bucăți în stoc', ['count' => $product->stock]));
        }

        return back();
    }

    public function destroy(Product $product, CartService $cart): RedirectResponse
    {
        $cart->remove($product);

        return back()->with('success', __('Produsul a fost scos din coș'));
    }
}
