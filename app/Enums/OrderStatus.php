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
            self::New => __('Nouă'),
            self::Confirmed => __('Confirmată'),
            self::Shipped => __('Expediată'),
            self::Delivered => __('Livrată'),
            self::Cancelled => __('Anulată'),
        };
    }

    /**
     * Statusurile în care poate trece comanda din statusul curent:
     * new → confirmed → shipped → delivered, iar până la livrare poate fi anulată.
     *
     * @return array<int, self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::New => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->nextStatuses(), true);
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
