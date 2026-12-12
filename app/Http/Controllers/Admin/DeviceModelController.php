<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\DeviceModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeviceModelController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/DeviceModels/Index', [
            'models' => DeviceModel::with('brand')->withCount('products')->orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DeviceModel::create($this->validated($request));

        return back()->with('success', __('Modelul a fost adăugat'));
    }

    public function update(Request $request, DeviceModel $model): RedirectResponse
    {
        $model->update($this->validated($request));

        return back()->with('success', __('Modelul a fost actualizat'));
    }

    public function destroy(DeviceModel $model): RedirectResponse
    {
        $model->delete(); // legăturile de compatibilitate se șterg automat (cascade)

        return back()->with('success', __('Modelul a fost șters'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:100'],
        ]);
    }
}
