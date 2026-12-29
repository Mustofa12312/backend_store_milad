<?php

namespace App\Enums;

enum FulfillmentMethod: string
{
    case PICKUP = 'pickup';
    case SHIPPING = 'shipping';

    public function label(): string
    {
        return match ($this) {
            self::PICKUP => 'Ambil di Lokasi (PP. Panyeppen)',
            self::SHIPPING => 'Pengiriman Ekspedisi',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $method) => [$method->value => $method->label()])
            ->all();
    }
}
