<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property bool $is_admin
 * @property bool $notify_orders
 * @property string|null $locale
 * @property string|null $notification_email
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $two_factor_expires_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
// doar câmpurile pe care utilizatorul le poate schimba singur (nu is_admin, nu codul 2FA)
#[Fillable(['name', 'email', 'phone', 'password', 'notification_email', 'notify_orders'])]
// nu ajung niciodată în JSON
#[Hidden(['password', 'remember_token', 'two_factor_code', 'two_factor_expires_at', 'two_factor_attempts'])]
class User extends Authenticatable
{
    /** Valorile implicite (aceleași ca în migrare), și pentru utilizatorii creați în cod. */
    protected $attributes = [
        'is_admin' => false,
        'notify_orders' => true,
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'notify_orders' => 'boolean',
            'two_factor_expires_at' => 'datetime',
        ];
    }

    /** Adresa la care trimitem notificările (Gmail-ul ales sau emailul contului). */
    public function notificationAddress(): string
    {
        return $this->notification_email ?: $this->email;
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Produsele salvate la favorite (prin tabelul `favorites`). */
    /** @return BelongsToMany<Product, $this> */
    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'favorites')->withTimestamps();
    }
}
