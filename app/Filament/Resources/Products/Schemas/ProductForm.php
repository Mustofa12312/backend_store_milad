<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\ProductVariant;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Produk')
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('sku')
                            ->label('SKU')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),
                        TextInput::make('name')
                            ->label('Nama Produk')
                            ->required()
                            ->maxLength(180)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set, ?string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(200),
                        Textarea::make('description')
                            ->label('Deskripsi Produk')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Harga, Stok & Status')
                    ->columns(3)
                    ->schema([
                        TextInput::make('price')
                            ->label('Harga Normal (Rp)')
                            ->required()
                            ->numeric()
                            ->prefix('Rp'),
                        TextInput::make('discount_price')
                            ->label('Harga Diskon (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->lt('price'),
                        TextInput::make('weight')
                            ->label('Berat (gram)')
                            ->numeric()
                            ->suffix('g'),
                        TextInput::make('stock')
                            ->label('Stok Fisik')
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->disabledOn('edit')
                            ->helperText('Setelah produk dibuat, ubah stok lewat aksi "Atur Stok". Jika ada varian, stok dihitung dari total varian.')
                            ->default(0),
                        TextInput::make('min_stock_threshold')
                            ->label('Batas Stok Minimum')
                            ->required()
                            ->numeric()
                            ->default(5),
                        TextInput::make('reserved_stock')
                            ->label('Stok Tereservasi')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->default(0),
                        Toggle::make('is_featured')
                            ->label('Produk Unggulan')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Aktif Ditampilkan')
                            ->default(true),
                    ]),

                Section::make('Pengaturan Pre-Order (Opsional)')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_preorder')
                            ->label('Aktifkan Pre-Order')
                            ->default(false),
                        Select::make('preorder_mode')
                            ->label('Mode Pre-Order')
                            ->options([
                                'always' => 'Khusus Pre-Order (Tidak bisa beli langsung)',
                                'when_out_of_stock' => 'Otomatis Pre-Order saat stok habis',
                            ])
                            ->default('always')
                            ->required(),
                        TextInput::make('preorder_estimate')
                            ->label('Estimasi Siap / Kirim')
                            ->placeholder('Contoh: Estimasi siap 7-14 hari kerja')
                            ->maxLength(150),
                        TextInput::make('preorder_quota')
                            ->label('Kuota Pre-Order (kosongkan = tanpa batas)')
                            ->numeric()
                            ->minValue(1),
                    ]),

                Section::make('Galeri Foto Produk')
                    ->schema([
                        Repeater::make('images')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->columns(3)
                            ->schema([
                                FileUpload::make('image_path')
                                    ->label('Foto')
                                    ->disk('public')
                                    ->directory('products')
                                    ->image()
                                    ->required(),
                                Toggle::make('is_primary')
                                    ->label('Foto Utama')
                                    ->default(false),
                                TextInput::make('sort_order')
                                    ->label('Urutan')
                                    ->numeric()
                                    ->default(1),
                            ]),
                    ]),

                Section::make('Varian Produk (Opsional)')
                    ->schema([
                        Repeater::make('variants')
                            ->relationship()
                            ->columns(3)
                            ->schema([
                                TextInput::make('variant_name')
                                    ->label('Nama Atribut (mis. Ukuran)')
                                    ->required(),
                                TextInput::make('variant_value')
                                    ->label('Nilai (mis. L - Deep Green)')
                                    ->required(),
                                TextInput::make('sku')
                                    ->label('SKU Varian')
                                    ->required()
                                    ->unique(ignoreRecord: true),
                                TextInput::make('price_adjustment')
                                    ->label('Selisih Harga (Rp)')
                                    ->numeric()
                                    ->default(0),
                                TextInput::make('stock')
                                    ->label('Stok Varian')
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->disabled(fn (?ProductVariant $record) => $record !== null)
                                    ->required(),
                                Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true),
                            ]),
                    ]),
            ]);
    }
}
