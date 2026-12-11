<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'customer_name', 'phone', 'address', 'city', 'payment_method',
    'comment', 'subtotal', 'shipping', 'total', 'status',
])]
class Order extends Model
{
    use HasFactory;

    protected $appends = ['status_label', 'payment_label'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'shipping' => 'integer',
            'total' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Statusul în română, de exemplu „Expediată”. */
    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }

    /** Metoda de plată în română. */
    public function getPaymentLabelAttribute(): string
    {
        return $this->payment_method === 'card' ? 'Card la livrare' : 'Numerar la livrare';
    }
}
