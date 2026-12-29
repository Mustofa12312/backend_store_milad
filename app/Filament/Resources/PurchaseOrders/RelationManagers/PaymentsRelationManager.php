<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

use App\Enums\PurchaseOrderPaymentType;
use App\Models\PurchaseOrderPayment;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Riwayat Pembayaran PO (DP & Pelunasan)';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('payment_type')
            ->columns([
                TextColumn::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta')),
                TextColumn::make('payment_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?PurchaseOrderPaymentType $state) => $state?->label() ?? '-'),
                TextColumn::make('payment_method')->label('Metode'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.')),
                TextColumn::make('reference_number')->label('Referensi')->placeholder('-'),
                TextColumn::make('recorder.name')->label('Dicatat Oleh')->placeholder('-'),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->label('Lihat Bukti')
                    ->visible(fn (PurchaseOrderPayment $record) => (bool) $record->proof_path)
                    ->url(fn (PurchaseOrderPayment $record) => route('admin.purchase-order.payment-proof', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
