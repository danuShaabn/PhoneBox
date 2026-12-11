<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'color'])]
class Category extends Model
{
    use HasFactory;

    /** Culorile pastel permise pentru categorii. */
    public const COLORS = ['lavender', 'peach', 'sky', 'mint', 'rose'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
