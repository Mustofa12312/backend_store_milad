<?php

namespace App\Filament\Widgets;

use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestPurchaseOrdersWidget extends TableWidget
{
    protected static ?string $heading = 'Purchase Order Terbaru & Tagihan Supplier';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole([
            UserRole::SUPER_ADMIN,
            UserRole::ADMIN_PRODUK,
            UserRole::ADMIN_KEUANGAN,
        ]) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => PurchaseOrder::query()->with('supplier')->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('po_number')->label('No. PO'),
                TextColumn::make('supplier.name')->label('Supplier'),
                TextColumn::make('grand_total')
                    ->label('Total PO')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.')),
                TextColumn::make('remaining_balance')
                    ->label('Sisa Tagihan')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.')),
                TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn (?PurchaseOrderPaymentStatus $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?PurchaseOrderPaymentStatus $state) => $state?->label() ?? '-'),
                TextColumn::make('status')
                    ->label('Status PO')
                    ->badge()
                    ->color(fn (?PurchaseOrderStatus $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?PurchaseOrderStatus $state) => $state?->label() ?? '-'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Kelola')
                    ->url(fn (PurchaseOrder $record) => PurchaseOrderResource::getUrl('edit', ['record' => $record])),
                Action::make('pdf')
                    ->label('Cetak PDF')
                    ->url(fn (PurchaseOrder $record) => route('admin.purchase-order.pdf', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
