<?php

namespace App\Enums;

enum PurchaseOrderPaymentStatus: string
{
    case UNPAID = 'UNPAID';
    case DP_PAID = 'DP_PAID';
    case PAID = 'PAID';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Belum Dibayar',
            self::DP_PAID => 'DP Terbayar',
            self::PAID => 'Lunas',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::UNPAID => 'danger',
            self::DP_PAID => 'warning',
            self::PAID => 'success',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
