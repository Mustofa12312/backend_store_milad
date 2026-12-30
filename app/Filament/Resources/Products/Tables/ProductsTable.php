<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\InventoryTransactionType;
use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\PurchaseOrderService;
use Filament\Actions\Action;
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
                IconColumn::make('is_preorder')
                    ->label('Pre-Order')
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
                TernaryFilter::make('is_preorder')->label('Pre-Order'),
                Filter::make('low_stock')
                    ->label('Stok Hampir Habis')
                    ->query(fn ($query) => $query->whereRaw('(stock - reserved_stock) <= min_stock_threshold')),
            ])
            ->recordActions([
                Action::make('adjust_stock')
                    ->label('Atur Stok')
                    ->color('warning')
                    ->form(fn (Product $record) => [
                        Select::make('product_variant_id')
                            ->label('Varian')
                            ->options(fn () => $record->variants->mapWithKeys(
                                fn (ProductVariant $v) => [$v->id => "{$v->variant_name}: {$v->variant_value} (stok: {$v->stock})"]
                            ))
                            ->visible(fn () => $record->variants->isNotEmpty())
                            ->required(),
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
                            ! empty($data['product_variant_id'])
                                ? $record->variants()->findOrFail($data['product_variant_id'])
                                : null,
                            InventoryTransactionType::from($data['type']),
                            (int) $data['quantity'],
                            $data['note'],
                            auth()->user()
                        );
                        Notification::make()->title('Stok berhasil diperbarui')->success()->send();
                    }),
                Action::make('quick_po')
                    ->label('Buat PO')
                    ->color('info')
                    ->form(fn (Product $record) => [
                        Select::make('supplier_id')
                            ->label('Supplier / Vendor')
                            ->options(fn () => Supplier::query()->active()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity_ordered')
                            ->label('Qty Dipesan')
                            ->numeric()
                            ->minValue(1)
                            ->default(50)
                            ->required(),
                        TextInput::make('unit_cost')
                            ->label('Harga Beli Satuan (Rp)')
                            ->numeric()
                            ->default((float) $record->price)
                            ->prefix('Rp')
                            ->required(),
                        Select::make('payment_scheme')
                            ->label('Skema Pembayaran')
                            ->options(PurchaseOrderPaymentScheme::options())
                            ->default(PurchaseOrderPaymentScheme::DP->value)
                            ->required(),
                        TextInput::make('dp_percentage')
                            ->label('Persentase DP (%)')
                            ->numeric()
                            ->default((int) Setting::getValue('po_default_dp_percentage', 50)),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $po = app(PurchaseOrderService::class)->create([
                            'supplier_id' => $data['supplier_id'],
                            'status' => PurchaseOrderStatus::DRAFT->value,
                            'payment_scheme' => $data['payment_scheme'],
                            'dp_percentage' => $data['dp_percentage'] ?? 50,
                            'items' => [[
                                'product_id' => $record->id,
                                'quantity_ordered' => (int) $data['quantity_ordered'],
                                'unit_cost' => (float) $data['unit_cost'],
                            ]],
                        ], auth()->user());

                        Notification::make()
                            ->title("PO {$po->po_number} berhasil dibuat")
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }
}
