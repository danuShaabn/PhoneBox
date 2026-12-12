<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Brands/Index', [
            'brands' => Brand::withCount('products', 'deviceModels')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Brand::create($this->validated($request));

        return back()->with('success', __('Brandul a fost adăugat'));
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $brand->update($this->validated($request, $brand));

        return back()->with('success', __('Brandul a fost actualizat'));
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        // altfel s-ar șterge și produsele și modelele brandului
        if ($brand->products()->exists() || $brand->deviceModels()->exists()) {
            return back()->with('error', __('Brandul are produse sau modele. Șterge-le întâi pe acestea.'));
        }

        $brand->delete();

        return back()->with('success', __('Brandul a fost șters'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Brand $brand = null): array
    {
        // slug-ul se generează doar la creare; la redenumire rămâne același,
        // ca linkurile vechi (de exemplu /produse?category=telefoane) să meargă în continuare
        $request->merge(['slug' => $brand?->slug ?? Str::slug($request->input('name', ''))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand)],
            'slug' => ['required', Rule::unique('brands')->ignore($brand)],
        ], [
            'name.unique' => __('Există deja un brand cu acest nume.'),
            'slug.unique' => __('Există deja un brand cu acest nume.'),
        ]);
    }
}
