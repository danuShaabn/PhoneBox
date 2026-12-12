<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Orders/Index', [
            'orders' => $request->user()
                ->orders()
                ->withCount('items')
                ->latest()
                ->get(),
        ]);
    }

    public function show(Order $order): Response
    {
        // OrderPolicy@view: doar proprietarul comenzii o poate vedea (altfel 404)
        Gate::authorize('view', $order);

        $order->load('items.product.category');

        return Inertia::render('Orders/Show', [
            'order' => $order,
        ]);
    }
}
