<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property OrderStatus $status
 * @property User|null $user
 */
#[Fillable([
    'customer_name', 'phone', 'address', 'city', 'payment_method',
    'comment', 'subtotal', 'shipping', 'total', 'status',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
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
        return $this->payment_method === 'card' ? __('Card la livrare') : __('Numerar la livrare');
    }
}
