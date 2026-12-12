<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Utilizatorii, pentru admin. Trimitem doar coloanele afișate
 * (nu parola, codul 2FA sau setările de notificări).
 */
class UserController extends Controller
{
    private const COLUMNS = ['id', 'name', 'email', 'phone', 'is_admin', 'created_at'];

    public function index(Request $request): Response
    {
        $search = $request->string('q')->trim()->toString();

        return Inertia::render('Admin/Users/Index', [
            'users' => User::query()
                ->select(self::COLUMNS)
                ->when($search, function ($query) use ($search) {
                    $like = '%'.Product::escapeLike($search).'%';
                    $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
                })
                ->withCount('orders')
                // totalul cheltuit, fără comenzile anulate
                ->withSum(['orders as orders_total' => fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled)], 'total')
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(User $user): Response
    {
        return Inertia::render('Admin/Users/Show', [
            'user' => $user->only(self::COLUMNS),
            'orders' => $user->orders()->withCount('items')->latest()->get(),
            'ordersTotal' => (int) $user->orders()->where('status', '!=', OrderStatus::Cancelled)->sum('total'),
        ]);
    }
}
