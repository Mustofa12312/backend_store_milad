<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\InventoryTransactionType;
use App\Models\Product;
use App\Services\InventoryService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('discount_price')
                    ->label('Diskon')
                    ->formatStateUsing(fn ($state) => $state ? 'Rp '.number_format((float) $state, 0, ',', '.') : '-'),
                TextColumn::make('available_stock')
                    ->label('Tersedia')
                    ->badge()
                    ->color(fn (Product $record) => $record->available_stock <= $record->min_stock_threshold ? 'danger' : 'success'),
                TextColumn::make('reserved_stock')
                    ->label('Reservasi')
                    ->numeric(),
                TextColumn::make('sold_count')
                    ->label('Terjual')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label('Unggulan')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Status Aktif'),
                TernaryFilter::make('is_featured')->label('Produk Unggulan'),
                Filter::make('low_stock')
                    ->label('Stok Hampir Habis')
                    ->query(fn ($query) => $query->whereRaw('(stock - reserved_stock) <= min_stock_threshold')),
            ])
            ->recordActions([
                Action::make('adjust_stock')
                    ->label('Atur Stok')
                    ->color('warning')
                    ->form([
                        Select::make('type')
                            ->label('Tipe Perubahan')
                            ->options([
                                InventoryTransactionType::IN->value => 'Stok Masuk (+)',
                                InventoryTransactionType::OUT->value => 'Stok Keluar (-)',
                                InventoryTransactionType::ADJUSTMENT->value => 'Set Stok Fisik Baru',
                            ])
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('note')
                            ->label('Catatan')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (Product $record, array $data): void {
                        app(InventoryService::class)->adjustStock(
                            $record,
                            null,
                            InventoryTransactionType::from($data['type']),
                            (int) $data['quantity'],
                            $data['note'],
                            auth()->user()
                        );
                        Notification::make()->title('Stok berhasil diperbarui')->success()->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
