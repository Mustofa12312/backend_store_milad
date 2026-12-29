<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING_PAYMENT = 'PENDING_PAYMENT';
    case WAITING_VERIFICATION = 'WAITING_VERIFICATION';
    case PROCESSING = 'PROCESSING';
    case READY_FOR_PICKUP = 'READY_FOR_PICKUP';
    case SHIPPED = 'SHIPPED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    case EXPIRED = 'EXPIRED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::PROCESSING => 'Sedang Diproses',
            self::READY_FOR_PICKUP => 'Siap Diambil',
            self::SHIPPED => 'Dikirim',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
            self::EXPIRED => 'Kedaluwarsa',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING_PAYMENT => 'warning',
            self::WAITING_VERIFICATION => 'info',
            self::PROCESSING => 'primary',
            self::READY_FOR_PICKUP => 'success',
            self::SHIPPED => 'info',
            self::COMPLETED => 'success',
            self::CANCELLED => 'danger',
            self::EXPIRED => 'gray',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
