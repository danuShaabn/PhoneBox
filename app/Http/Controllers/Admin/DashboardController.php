<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Sub acest stoc, produsul apare în lista „Stoc mic”. */
    public const LOW_STOCK = 5;

    public function __invoke(): Response
    {
        // comenzile anulate nu intră în venituri
        $paid = Order::where('status', '!=', OrderStatus::Cancelled);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'ordersToday' => Order::whereDate('created_at', today())->count(),
                'ordersTotal' => Order::count(),
                'revenueToday' => (int) (clone $paid)->whereDate('created_at', today())->sum('total'),
                'revenueTotal' => (int) (clone $paid)->sum('total'),
                'newOrders' => Order::where('status', OrderStatus::New)->count(),
            ],
            'lowStock' => Product::with('category')
                ->where('stock', '<', self::LOW_STOCK)
                ->orderBy('stock')
                ->get(),
            'recentOrders' => Order::latest()->take(5)->get(),
            'lowStockLimit' => self::LOW_STOCK,
        ]);
    }
}
