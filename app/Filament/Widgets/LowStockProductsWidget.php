<?php

namespace App\Filament\Widgets;

use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LowStockProductsWidget extends TableWidget
{
    protected static ?string $heading = 'Peringatan Stok Minimum (Siap Dibuatkan PO)';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole([
            UserRole::SUPER_ADMIN,
            UserRole::ADMIN_PRODUK,
        ]) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Product::query()
                ->with('category')
                ->whereRaw('(stock - reserved_stock) <= min_stock_threshold')
                ->orderByRaw('(stock - reserved_stock) ASC'))
            ->paginated([5])
            ->emptyStateHeading('Semua stok produk aman')
            ->emptyStateDescription('Tidak ada produk di bawah batas stok minimum saat ini.')
            ->columns([
                TextColumn::make('sku')->label('SKU'),
                TextColumn::make('name')->label('Produk'),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('available_stock')
                    ->label('Stok Tersedia')
                    ->badge()
                    ->color('danger'),
                TextColumn::make('min_stock_threshold')->label('Batas Min'),
            ])
            ->recordActions([
                Action::make('create_po')
                    ->label('Buat PO Restock')
                    ->color('warning')
                    ->form(fn (Product $record) => [
                        Select::make('supplier_id')
                            ->label('Supplier / Vendor')
                            ->options(fn () => Supplier::query()->active()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity_ordered')
                            ->label('Jumlah Dipesan')
                            ->numeric()
                            ->minValue(1)
                            ->default(50)
                            ->required(),
                        TextInput::make('unit_cost')
                            ->label('Harga Beli Satuan (Rp)')
                            ->numeric()
                            ->minValue(0)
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
                        Textarea::make('notes')
                            ->label('Catatan PO')
                            ->default("Restock otomatis untuk {$record->name} ({$record->sku})")
                            ->rows(2),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $po = app(PurchaseOrderService::class)->create([
                            'supplier_id' => $data['supplier_id'],
                            'status' => PurchaseOrderStatus::DRAFT->value,
                            'payment_scheme' => $data['payment_scheme'],
                            'dp_percentage' => $data['dp_percentage'] ?? 50,
                            'notes' => $data['notes'] ?? null,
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
            ]);
    }
}
