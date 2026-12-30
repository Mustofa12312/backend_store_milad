<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Purchase Order')
                    ->columns(3)
                    ->schema([
                        TextInput::make('po_number')
                            ->label('Nomor PO')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Dibuat otomatis (PO-...)'),
                        Select::make('supplier_id')
                            ->label('Supplier / Vendor')
                            ->relationship('supplier', 'name', fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('status')
                            ->label('Status PO')
                            ->options(fn (string $operation) => $operation === 'create'
                                ? array_intersect_key(PurchaseOrderStatus::options(), array_flip([
                                    PurchaseOrderStatus::DRAFT->value,
                                    PurchaseOrderStatus::SUBMITTED->value,
                                ]))
                                : PurchaseOrderStatus::options())
                            ->default(PurchaseOrderStatus::DRAFT->value)
                            ->disabledOn('edit')
                            ->required(),
                        DatePicker::make('order_date')
                            ->label('Tanggal PO')
                            ->default(now())
                            ->required(),
                        DatePicker::make('expected_date')
                            ->label('Estimasi Barang Tiba'),
                        Select::make('payment_status')
                            ->label('Status Pembayaran')
                            ->options(PurchaseOrderPaymentStatus::options())
                            ->default(PurchaseOrderPaymentStatus::UNPAID->value)
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('notes')
                            ->label('Catatan Pengadaan')
                            ->default(fn () => Setting::getValue('po_terms', ''))
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Skema Pembayaran (DP / Penuh) & Biaya')
                    ->columns(3)
                    ->schema([
                        Select::make('payment_scheme')
                            ->label('Skema Pembayaran')
                            ->options(PurchaseOrderPaymentScheme::options())
                            ->default(PurchaseOrderPaymentScheme::DP->value)
                            ->live()
                            ->required(),
                        TextInput::make('dp_percentage')
                            ->label('Persentase DP (%)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->default(fn () => (int) Setting::getValue('po_default_dp_percentage', 50))
                            ->suffix('%')
                            ->visible(fn (callable $get) => $get('payment_scheme') === PurchaseOrderPaymentScheme::DP->value),
                        TextInput::make('dp_amount')
                            ->label('Nominal DP (Otomatis)')
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('discount_total')
                            ->label('Diskon Supplier (Rp)')
                            ->numeric()
                            ->default(0)
                            ->prefix('Rp'),
                        TextInput::make('tax_total')
                            ->label('Pajak (Rp)')
                            ->numeric()
                            ->default(0)
                            ->prefix('Rp'),
                        TextInput::make('shipping_cost')
                            ->label('Ongkos Kirim (Rp)')
                            ->numeric()
                            ->default(0)
                            ->prefix('Rp'),
                    ]),

                Section::make('Daftar Barang yang Dipesan')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->minItems(1)
                            ->columns(3)
                            ->schema([
                                Select::make('product_id')
                                    ->label('Produk')
                                    ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                                    ->searchable()
                                    ->live()
                                    ->required()
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        $product = $state ? Product::query()->find($state) : null;
                                        if ($product) {
                                            $set('product_name', $product->name);
                                            $set('sku', $product->sku);
                                            $set('product_variant_id', null);
                                            $set('variant_label', null);
                                            $set('unit_cost', (float) $product->price);
                                        }
                                    }),
                                Select::make('product_variant_id')
                                    ->label('Varian (Opsional)')
                                    ->options(function (callable $get) {
                                        $productId = $get('product_id');
                                        if (! $productId) {
                                            return [];
                                        }

                                        return ProductVariant::query()
                                            ->where('product_id', $productId)
                                            ->get()
                                            ->mapWithKeys(fn (ProductVariant $v) => [$v->id => "{$v->variant_name}: {$v->variant_value}"]);
                                    })
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        $variant = $state ? ProductVariant::query()->find($state) : null;
                                        if ($variant) {
                                            $set('sku', $variant->sku);
                                            $set('variant_label', "{$variant->variant_name}: {$variant->variant_value}");
                                        }
                                    }),
                                TextInput::make('sku')
                                    ->label('SKU')
                                    ->required(),
                                TextInput::make('product_name')
                                    ->label('Nama Produk (Snapshot)')
                                    ->required(),
                                TextInput::make('variant_label')
                                    ->label('Label Varian')
                                    ->placeholder('-'),
                                TextInput::make('quantity_ordered')
                                    ->label('Qty Dipesan')
                                    ->numeric()
                                    ->minValue(1)
                                    ->default(10)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $get, callable $set) => $set('subtotal', round((int) $state * (float) $get('unit_cost'), 2)))
                                    ->required(),
                                TextInput::make('unit_cost')
                                    ->label('Harga Beli Satuan (Rp)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('Rp')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $get, callable $set) => $set('subtotal', round((int) $get('quantity_ordered') * (float) $state, 2)))
                                    ->required(),
                                TextInput::make('quantity_received')
                                    ->label('Sudah Diterima')
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('subtotal')
                                    ->label('Subtotal (Rp)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(true),
                            ]),
                    ]),
            ]);
    }
}
