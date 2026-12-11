<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\CartService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $onSale = Product::with('brand', 'category')
            ->whereNotNull('old_price')
            ->where('stock', '>', 0)
            ->latest()
            ->get();

        return Inertia::render('Home', [
            // telefonul vedetă: cel mai scump telefon recomandat
            'hero' => Product::with('brand', 'category')
                ->where('is_featured', true)
                ->whereHas('category', fn ($c) => $c->where('slug', 'telefoane'))
                ->orderByDesc('price')
                ->first(),
            // oferta zilei: în fiecare zi alt produs cu reducere (după ziua din an)
            'deal' => $onSale->isNotEmpty()
                ? $onSale[now()->dayOfYear % $onSale->count()]
                : null,
            // categoriile după slug, ca pagina să le poată așeza în grilă;
            // fiecare primește ca „copertă” poza unui produs din ea (întâi cele recomandate)
            'categories' => Category::withCount('products')->get()
                ->each(fn (Category $category) => $category->setAttribute(
                    'cover',
                    $category->products()->whereNotNull('image')
                        ->orderByDesc('is_featured')->orderByDesc('price')->first()?->image_url,
                ))
                ->keyBy('slug'),
            'brands' => Brand::orderBy('name')->get(),
            'featured' => Product::with('brand', 'category')
                ->where('is_featured', true)
                ->latest()
                ->take(8)
                ->get(),
            'onSale' => $onSale->take(8)->values(),
            'maxDiscount' => $onSale->max('discount_percent') ?? 0,
            'freeShippingFrom' => CartService::FREE_SHIPPING_FROM,
            'shippingCost' => CartService::SHIPPING_COST,
        ]);
    }
}
