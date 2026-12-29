<?php

namespace App\Filament\Resources\PurchaseOrderPayments;

use App\Enums\PurchaseOrderPaymentType;
use App\Enums\UserRole;
use App\Filament\Resources\PurchaseOrderPayments\Pages\ListPurchaseOrderPayments;
use App\Models\PurchaseOrderPayment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PurchaseOrderPaymentResource extends Resource
{
    protected static ?string $model = PurchaseOrderPayment::class;

    protected static string|UnitEnum|null $navigationGroup = 'Pengadaan (PO)';

    protected static ?string $navigationLabel = 'Pembayaran PO (DP/Lunas)';

    protected static ?string $modelLabel = 'Pembayaran PO';

    protected static ?string $pluralModelLabel = 'Pembayaran PO';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([
            UserRole::SUPER_ADMIN,
            UserRole::ADMIN_KEUANGAN,
        ]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('purchaseOrder.po_number')
                    ->label('No. PO')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('purchaseOrder.supplier.name')
                    ->label('Supplier')
                    ->searchable(),
                TextColumn::make('payment_type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (?PurchaseOrderPaymentType $state) => match ($state) {
                        PurchaseOrderPaymentType::DP => 'warning',
                        PurchaseOrderPaymentType::SETTLEMENT, PurchaseOrderPaymentType::FULL => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?PurchaseOrderPaymentType $state) => $state?->label() ?? '-'),
                TextColumn::make('payment_method')->label('Metode'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('reference_number')->label('Referensi')->placeholder('-'),
                TextColumn::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta'))
                    ->sortable(),
                TextColumn::make('recorder.name')->label('Dicatat Oleh')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('payment_type')
                    ->label('Jenis Pembayaran')
                    ->options(PurchaseOrderPaymentType::options()),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->label('Lihat Bukti')
                    ->color('info')
                    ->visible(fn (PurchaseOrderPayment $record) => (bool) $record->proof_path)
                    ->url(fn (PurchaseOrderPayment $record) => route('admin.purchase-order.payment-proof', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrderPayments::route('/'),
        ];
    }
}
