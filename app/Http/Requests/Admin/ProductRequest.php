<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\ProductController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rutele de admin sunt protejate de middleware-ul `admin`
    }

    /** Dacă slug-ul e lăsat gol, îl generăm din nume („iPhone 16” → „iphone-16”). */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('name', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->route('product'); // null la creare

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products')->ignore($product)],
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['required', 'exists:brands,id'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:1'],
            'old_price' => ['nullable', 'integer', 'gt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'color' => ['nullable', 'string', 'max:50'],
            'storage_gb' => ['nullable', 'integer', Rule::in(ProductController::STORAGES)],
            'is_featured' => ['boolean'],
            'image' => ['nullable', 'image', 'max:2048'], // cel mult 2 MB
            'remove_image' => ['boolean'],
            'device_model_ids' => ['array'],
            'device_model_ids.*' => ['integer', 'exists:device_models,id'],
            'specs' => ['array'],
            'specs.*.key' => ['required', 'string', 'max:50'],
            'specs.*.value' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.unique' => __('Există deja un produs cu acest slug. Schimbă numele sau slug-ul.'),
            'old_price.gt' => __('Prețul vechi trebuie să fie mai mare decât prețul actual.'),
            'image.max' => __('Imaginea poate avea cel mult 2 MB.'),
            'specs.*.key.required' => __('Completează numele specificației.'),
            'specs.*.value.required' => __('Completează valoarea specificației.'),
        ];
    }

    /**
     * Datele gata de salvat în tabelul `products`.
     *
     * @return array<string, mixed>
     */
    public function productData(): array
    {
        $data = collect($this->validated())
            ->except(['image', 'remove_image', 'device_model_ids', 'specs'])
            ->all();

        // [['key' => 'Ecran', 'value' => '6,1"'], ...] → ['Ecran' => '6,1"', ...]
        /** @var array<int, array{key: string, value: string}> $specifications */
        $specifications = $this->validated('specs', []);
        $specs = collect($specifications)
            ->mapWithKeys(fn ($spec) => [$spec['key'] => $spec['value']])
            ->all();

        $data['specs'] = $specs ?: null;
        $data['is_featured'] = $this->boolean('is_featured');

        return $data;
    }
}
