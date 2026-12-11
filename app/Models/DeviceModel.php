<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un model de telefon (de exemplu „iPhone 15”), folosit pentru compatibilitatea accesoriilor.
 */
#[Fillable(['brand_id', 'name'])]
class DeviceModel extends Model
{
    use HasFactory;

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** Accesoriile compatibile cu acest model. */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
