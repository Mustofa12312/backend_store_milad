<?php

namespace App\Enums;

enum PurchaseOrderPaymentScheme: string
{
    case FULL = 'full';
    case DP = 'dp';

    public function label(): string
    {
        return match ($this) {
            self::FULL => 'Bayar Penuh (100%)',
            self::DP => 'DP (Uang Muka) & Pelunasan',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $scheme) => [$scheme->value => $scheme->label()])
            ->all();
    }
}
