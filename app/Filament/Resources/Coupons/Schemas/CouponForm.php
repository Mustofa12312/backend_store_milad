<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Enums\DiscountType;
use App\Filament\Forms\MoneyInput;
use App\Support\Rupiah;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')
                    ->label('Kode Voucher')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state) => strtoupper(trim($state)))
                    ->maxLength(50),
                TextInput::make('description')
                    ->label('Deskripsi Promo')
                    ->maxLength(255),
                Select::make('discount_type')
                    ->label('Tipe Diskon')
                    ->options(DiscountType::options())
                    ->required(),
                MoneyInput::make('discount_value')
                    ->label('Nilai Diskon')
                    ->prefix(null)
                    ->helperText('Persen (maks. 100) atau rupiah, sesuai tipe diskon.')
                    // Only rupiah gets separators; the type is read in the browser so switching it applies at once.
                    ->mask(RawJs::make("\$wire.data?.discount_type === 'fixed' ? ".Rupiah::MASK.' : $input'))
                    ->minValue(1)
                    ->maxValue(function (callable $get) {
                        $type = $get('discount_type');
                        $type = $type instanceof DiscountType ? $type : DiscountType::tryFrom((string) $type);

                        return $type === DiscountType::PERCENTAGE ? 100 : null;
                    })
                    ->required(),
                MoneyInput::make('minimum_purchase')
                    ->label('Minimum Pembelian (Rp)')
                    ->default(0)
                    ->required(),
                MoneyInput::make('maximum_discount')
                    ->label('Maksimum Diskon (Rp)'),
                TextInput::make('usage_limit')
                    ->label('Batas Penggunaan')
                    ->numeric(),
                TextInput::make('used_count')
                    ->label('Sudah Digunakan')
                    ->numeric()
                    ->default(0)
                    ->disabled(),
                DateTimePicker::make('starts_at')
                    ->label('Mulai Berlaku (WIB)')
                    ->timezone(config('app.display_timezone', 'Asia/Jakarta'))
                    ->required(),
                DateTimePicker::make('expires_at')
                    ->label('Berakhir Pada (WIB)')
                    ->timezone(config('app.display_timezone', 'Asia/Jakarta'))
                    ->after('starts_at')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
