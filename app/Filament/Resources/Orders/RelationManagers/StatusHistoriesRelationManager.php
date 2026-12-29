<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\OrderStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatusHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistories';

    protected static ?string $title = 'Riwayat Status Pesanan';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?OrderStatus $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?OrderStatus $state) => $state?->label() ?? '-'),
                TextColumn::make('description')->label('Keterangan')->wrap(),
                TextColumn::make('changer.name')->label('Diubah Oleh')->placeholder('Sistem'),
            ]);
    }
}
