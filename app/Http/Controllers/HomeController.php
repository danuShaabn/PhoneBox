<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Home', [
            'categories' => Category::withCount('products')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'featured' => Product::with('brand', 'category')
                ->where('is_featured', true)
                ->latest()
                ->take(8)
                ->get(),
            'onSale' => Product::with('brand', 'category')
                ->whereNotNull('old_price')
                ->where('stock', '>', 0)
                ->latest()
                ->take(8)
                ->get(),
        ]);
    }
}
