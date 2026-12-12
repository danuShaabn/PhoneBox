<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ProductController as ShopProductController;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('q')->toString();

        return Inertia::render('Admin/Products/Index', [
            'products' => Product::with('category', 'brand')
                ->when($search, fn ($q) => $q->where('name', 'like', '%'.Product::escapeLike($search).'%'))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = new Product($request->productData());

        if ($request->hasFile('image')) {
            // salvat în storage/app/public/products, accesibil prin /storage/products/...
            $product->image = $request->file('image')->store('products', 'public');
        }

        $product->save();
        $product->deviceModels()->sync($request->validated('device_model_ids', []));

        return redirect()->route('admin.products.index')->with('success', __('Produsul a fost adăugat'));
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => $product->load('deviceModels'),
            ...$this->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->fill($request->productData());

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            $this->deleteImage($product);
            $product->image = $request->hasFile('image')
                ? $request->file('image')->store('products', 'public')
                : null;
        }

        $product->save();
        $product->deviceModels()->sync($request->validated('device_model_ids', []));

        return redirect()->route('admin.products.index')->with('success', __('Produsul a fost actualizat'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->deleteImage($product);
        $product->delete(); // comenzile vechi păstrează numele și prețul produsului

        return back()->with('success', __('Produsul a fost șters'));
    }

    /** Listele pentru select-urile din formular. */
    private function formOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'models' => DeviceModel::with('brand')->orderBy('name')->get(),
            'storages' => ShopProductController::STORAGES,
        ];
    }

    /** Șterge fișierul imaginii de pe disc (doar dacă e încărcat de noi, nu un URL extern). */
    private function deleteImage(Product $product): void
    {
        if ($product->image && ! str_starts_with($product->image, 'http')) {
            Storage::disk('public')->delete($product->image);
        }
    }
}
