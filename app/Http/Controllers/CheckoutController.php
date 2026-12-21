<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\Mailer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cart): Response|RedirectResponse
    {
        if ($cart->count() === 0) {
            return redirect()->route('cart.index');
        }

        return Inertia::render('Checkout/Create', [
            'lines' => $cart->lines(),
            'subtotal' => $cart->subtotal(),
            'shipping' => $cart->shipping(),
            'total' => $cart->total(),
            'freeShippingFrom' => CartService::FREE_SHIPPING_FROM,
        ]);
    }

    public function store(StoreOrderRequest $request, CartService $cart, Mailer $mailer): RedirectResponse
    {
        if ($cart->count() === 0) {
            return redirect()->route('cart.index');
        }

        $data = $request->validated();
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        /*
         * Totul se face într-o tranzacție: dacă un produs nu mai are stoc,
         * se aruncă o excepție și nimic nu se salvează (nici comanda, nici stocul).
         */
        $order = DB::transaction(function () use ($user, $data, $cart) {
            $order = $user->orders()->create([
                ...$data,
                'subtotal' => $cart->subtotal(),
                'shipping' => $cart->shipping(),
                'total' => $cart->total(),
                'status' => OrderStatus::New,
            ]);

            foreach ($cart->items() as $productId => $quantity) {
                // lockForUpdate: blocăm rândul până la finalul tranzacției,
                // ca doi clienți să nu cumpere simultan ultima bucată
                $product = Product::lockForUpdate()->find($productId);

                if (! $product) {
                    continue; // produsul a fost șters din magazin între timp
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => __('Stoc insuficient: :name (mai sunt :count buc.)', ['name' => $product->name, 'count' => $product->stock]),
                    ]);
                }

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $quantity,
                ]);

                $product->decrement('stock', $quantity);
            }

            return $order;
        });

        $cart->clear();

        // email de confirmare, dacă utilizatorul vrea notificări despre comenzi
        if ($user->notify_orders) {
            $mailer->sendTo($user, 'Comanda #:id a fost plasată', ['id' => $order->id], 'order-placed', [
                'order' => $order->load('items'),
            ]);
        }

        return redirect()->route('orders.show', $order)->with('success', __('Comanda a fost plasată'));
    }
}
