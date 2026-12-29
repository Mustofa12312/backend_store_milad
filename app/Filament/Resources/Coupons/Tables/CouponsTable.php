<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Enums\DiscountType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable(),
                TextColumn::make('discount_type')
                    ->label('Tipe')
                    ->formatStateUsing(fn (?DiscountType $state) => $state?->label() ?? '-'),
                TextColumn::make('discount_value')->label('Nilai')->numeric(),
                TextColumn::make('used_count')->label('Terpakai')->numeric(),
                TextColumn::make('usage_limit')->label('Kuota')->placeholder('Tak Terbatas'),
                TextColumn::make('expires_at')
                    ->label('Berakhir')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta')),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
