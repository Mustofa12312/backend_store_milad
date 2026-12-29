<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case UNPAID = 'UNPAID';
    case WAITING_VERIFICATION = 'WAITING_VERIFICATION';
    case PAID = 'PAID';
    case REJECTED = 'REJECTED';
    case EXPIRED = 'EXPIRED';
    case REFUNDED = 'REFUNDED';

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Belum Dibayar',
            self::WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::PAID => 'Lunas',
            self::REJECTED => 'Ditolak',
            self::EXPIRED => 'Kedaluwarsa',
            self::REFUNDED => 'Dikembalikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::UNPAID => 'warning',
            self::WAITING_VERIFICATION => 'info',
            self::PAID => 'success',
            self::REJECTED => 'danger',
            self::EXPIRED => 'gray',
            self::REFUNDED => 'warning',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
