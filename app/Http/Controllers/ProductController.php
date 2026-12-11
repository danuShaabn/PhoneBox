<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /** Valorile permise pentru sortare. */
    public const SORTS = ['newest', 'price_asc', 'price_desc'];

    /** Opțiunile de memorie din filtru (GB). */
    public const STORAGES = [128, 256, 512];

    public function index(Request $request): Response
    {
        $filters = $this->validFilters($request);

        $products = Product::with('brand', 'category')
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('name', 'like', '%'.Product::escapeLike($v).'%'))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->when($filters['brand'] ?? null, fn ($q, $v) => $q->whereHas('brand', fn ($b) => $b->whereIn('slug', $v)))
            ->when($filters['min'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($filters['max'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v))
            ->when($filters['storage'] ?? null, fn ($q, $v) => $q->whereIn('storage_gb', $v))
            ->when($filters['color'] ?? null, fn ($q, $v) => $q->whereIn('color', $v))
            ->when($filters['model'] ?? null, fn ($q, $v) => $q->whereHas('deviceModels', fn ($m) => $m->where('device_models.id', $v)))
            ->when($filters['in_stock'] ?? false, fn ($q) => $q->where('stock', '>', 0))
            ->when($filters['sale'] ?? false, fn ($q) => $q->whereNotNull('old_price'))
            ->when(($filters['sort'] ?? null) === 'price_asc', fn ($q) => $q->orderBy('price'))
            ->when(($filters['sort'] ?? null) === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => (object) $filters, // obiect și când e gol, ca în Vue să fie {} și nu []
            'categories' => Category::all(),
            'brands' => Brand::orderBy('name')->get(),
            'models' => DeviceModel::orderBy('name')->get(),
            'colors' => Product::whereNotNull('color')->distinct()->orderBy('color')->pluck('color'),
            'storages' => self::STORAGES,
            'priceRange' => [
                'min' => (int) Product::min('price'),
                'max' => (int) Product::max('price'),
            ],
        ]);
    }

    public function show(Product $product): Response
    {
        $product->load('brand', 'category', 'deviceModels');

        // accesoriile care au cel puțin un model de telefon comun cu produsul curent
        $modelIds = $product->deviceModels->pluck('id');

        $compatible = Product::with('brand', 'category')
            ->whereKeyNot($product->id)
            ->whereHas('category', fn ($c) => $c->where('slug', '!=', 'telefoane'))
            ->whereHas('deviceModels', fn ($m) => $m->whereIn('device_models.id', $modelIds))
            ->take(8)
            ->get();

        return Inertia::render('Products/Show', [
            'product' => $product,
            'compatible' => $product->category->slug === 'telefoane' ? $compatible : [],
            'similar' => Product::with('brand', 'category')
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)
                ->inRandomOrder()
                ->take(4)
                ->get(),
        ]);
    }

    /**
     * Citește filtrele din URL și le păstrează doar pe cele valide.
     * Parametrii greșiți (de exemplu ?sort=abc sau ?max=xyz) sunt ignorați, nu dau eroare.
     *
     * @return array<string, mixed>
     */
    private function validFilters(Request $request): array
    {
        $input = $request->query();

        // ?brand=apple și ?brand[]=apple&brand[]=samsung trebuie să meargă la fel
        foreach (['brand', 'storage', 'color'] as $key) {
            if (isset($input[$key]) && ! is_array($input[$key])) {
                $input[$key] = [$input[$key]];
            }
        }

        $validator = Validator::make($input, [
            'q' => ['string', 'max:100'],
            'category' => ['string', 'exists:categories,slug'],
            'brand' => ['array'],
            'brand.*' => ['string'],
            'min' => ['integer', 'min:0'],
            'max' => ['integer', 'min:0'],
            'storage' => ['array'],
            'storage.*' => ['integer', 'in:'.implode(',', self::STORAGES)],
            'color' => ['array'],
            'color.*' => ['string'],
            'model' => ['integer', 'exists:device_models,id'],
            'in_stock' => ['boolean'],
            'sale' => ['boolean'],
            'sort' => ['string', 'in:'.implode(',', self::SORTS)],
        ]);

        // valid() întoarce doar câmpurile care au trecut validarea
        $filters = collect($validator->valid())
            ->only(['q', 'category', 'brand', 'min', 'max', 'storage', 'color', 'model', 'in_stock', 'sale', 'sort'])
            ->filter(fn ($value) => $value !== null && $value !== '' && $value !== [])
            ->all();

        foreach (['in_stock', 'sale'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = filter_var($filters[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $filters;
    }
}
