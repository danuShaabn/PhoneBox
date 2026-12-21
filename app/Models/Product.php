<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $slug
 * @property string|null $image
 */
#[Fillable([
    'category_id', 'brand_id', 'name', 'slug', 'description', 'price', 'old_price',
    'stock', 'color', 'storage_gb', 'specs', 'image', 'is_featured',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** Câmpuri calculate, trimise automat și în Vue. */
    protected $appends = ['image_url', 'discount_percent'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'old_price' => 'integer',
            'stock' => 'integer',
            'storage_gb' => 'integer',
            'specs' => 'array',
            'is_featured' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** Modelele de telefon cu care e compatibil (pentru accesorii). */
    /** @return BelongsToMany<DeviceModel, $this> */
    public function deviceModels(): BelongsToMany
    {
        return $this->belongsToMany(DeviceModel::class);
    }

    /** Utilizatorii care au produsul la favorite. */
    /** @return BelongsToMany<User, $this> */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    /**
     * Pregătește textul căutat pentru LIKE: %, _ și \ devin caractere obișnuite.
     * (Valoarea ajunge oricum în SQL ca parametru legat, deci nu e risc de SQL injection;
     * aici doar evităm ca „%” să însemne „orice”.)
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /** URL-ul public al imaginii sau null (UI-ul afișează atunci un placeholder). */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return str_starts_with($this->image, 'http')
            ? $this->image
            : Storage::disk('public')->url($this->image);
    }

    /** Reducerea în procente (de exemplu 15 pentru -15%) sau null. */
    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->old_price || $this->old_price <= $this->price) {
            return null;
        }

        return (int) round(100 - $this->price * 100 / $this->old_price);
    }
}
