<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN_PRODUK = 'admin_produk';
    case ADMIN_PESANAN = 'admin_pesanan';
    case ADMIN_KEUANGAN = 'admin_keuangan';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN_PRODUK => 'Admin Produk',
            self::ADMIN_PESANAN => 'Admin Pesanan',
            self::ADMIN_KEUANGAN => 'Admin Keuangan',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
