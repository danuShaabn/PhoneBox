<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories/Index', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'colors' => Category::COLORS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request));

        return back()->with('success', __('Categoria a fost adăugată'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return back()->with('success', __('Categoria a fost actualizată'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        // altfel s-ar șterge și toate produsele din categorie
        if ($category->products()->exists()) {
            return back()->with('error', __('Categoria are produse. Mută sau șterge întâi produsele.'));
        }

        $category->delete();

        return back()->with('success', __('Categoria a fost ștearsă'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        // slug-ul se generează doar la creare; la redenumire rămâne același,
        // ca linkurile vechi (de exemplu /produse?category=telefoane) să meargă în continuare
        $request->merge(['slug' => $category?->slug ?? Str::slug($request->input('name', ''))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category)],
            'slug' => ['required', Rule::unique('categories')->ignore($category)],
            'color' => ['required', Rule::in(Category::COLORS)],
        ], [
            'name.unique' => __('Există deja o categorie cu acest nume.'),
            'slug.unique' => __('Există deja o categorie cu acest nume.'),
        ]);
    }
}
