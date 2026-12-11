<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Textul în română afișat în interfață.
     */
    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouă',
            self::Confirmed => 'Confirmată',
            self::Shipped => 'Expediată',
            self::Delivered => 'Livrată',
            self::Cancelled => 'Anulată',
        };
    }

    /**
     * Lista de statusuri pentru select-uri: [['value' => 'new', 'label' => 'Nouă'], ...].
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status) => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
