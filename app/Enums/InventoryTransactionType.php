<?php

namespace App\Enums;

enum InventoryTransactionType: string
{
    case IN = 'in';
    case OUT = 'out';
    case ADJUSTMENT = 'adjustment';
    case RESERVE = 'reserve';
    case RELEASE = 'release';

    public function label(): string
    {
        return match ($this) {
            self::IN => 'Stok Masuk',
            self::OUT => 'Stok Keluar',
            self::ADJUSTMENT => 'Penyesuaian',
            self::RESERVE => 'Reservasi Checkout',
            self::RELEASE => 'Pelepasan Reservasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::IN => 'success',
            self::OUT => 'danger',
            self::ADJUSTMENT => 'warning',
            self::RESERVE => 'info',
            self::RELEASE => 'gray',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->label()])
            ->all();
    }
}
