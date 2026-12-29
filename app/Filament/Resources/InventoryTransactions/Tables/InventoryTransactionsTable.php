<?php

namespace App\Filament\Resources\InventoryTransactions\Tables;

use App\Enums\InventoryTransactionType;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta'))
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (?InventoryTransactionType $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?InventoryTransactionType $state) => $state?->label() ?? '-'),
                TextColumn::make('quantity')
                    ->label('Perubahan')
                    ->numeric(),
                TextColumn::make('stock_before')->label('Sebelum')->numeric(),
                TextColumn::make('stock_after')->label('Sesudah')->numeric(),
                TextColumn::make('order.order_number')
                    ->label('Pesanan')
                    ->placeholder('-'),
                TextColumn::make('purchaseOrder.po_number')
                    ->label('Purchase Order')
                    ->placeholder('-'),
                TextColumn::make('note')
                    ->label('Catatan')
                    ->wrap(),
                TextColumn::make('creator.name')
                    ->label('Oleh')
                    ->placeholder('Sistem'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options(InventoryTransactionType::options()),
            ]);
    }
}
