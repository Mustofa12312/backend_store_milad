<?php

namespace App\Enums;

enum PurchaseOrderPaymentType: string
{
    case DP = 'dp';
    case SETTLEMENT = 'settlement';
    case FULL = 'full';

    public function label(): string
    {
        return match ($this) {
            self::DP => 'DP (Uang Muka)',
            self::SETTLEMENT => 'Pelunasan',
            self::FULL => 'Pembayaran Penuh',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->label()])
            ->all();
    }
}
