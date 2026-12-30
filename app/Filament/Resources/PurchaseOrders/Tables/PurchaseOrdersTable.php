<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderPaymentType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('po_number')
                    ->label('No. PO')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('order_date')
                    ->label('Tanggal PO')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('payment_scheme')
                    ->label('Skema')
                    ->formatStateUsing(fn (?PurchaseOrderPaymentScheme $state) => $state === PurchaseOrderPaymentScheme::DP ? 'DP & Lunas' : 'Penuh'),
                TextColumn::make('grand_total')
                    ->label('Total PO')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Dibayar')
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
            ->filters([
                SelectFilter::make('status')
                    ->label('Status PO')
                    ->options(PurchaseOrderStatus::options()),
                SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options(PurchaseOrderPaymentStatus::options()),
                SelectFilter::make('supplier_id')
                    ->label('Supplier')
                    ->relationship('supplier', 'name'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (PurchaseOrder $record) => in_array($record->status, [
                        PurchaseOrderStatus::DRAFT,
                        PurchaseOrderStatus::SUBMITTED,
                    ], true) && (auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_KEUANGAN]) ?? false))
                    ->action(function (PurchaseOrder $record): void {
                        app(PurchaseOrderService::class)->approve($record, auth()->user());
                        Notification::make()->title('Purchase Order disetujui')->success()->send();
                    }),

                Action::make('mark_ordered')
                    ->label('Pesan ke Supplier')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (PurchaseOrder $record) => in_array($record->status, [
                        PurchaseOrderStatus::DRAFT,
                        PurchaseOrderStatus::SUBMITTED,
                        PurchaseOrderStatus::APPROVED,
                    ], true) && (auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_PRODUK]) ?? false))
                    ->action(function (PurchaseOrder $record): void {
                        app(PurchaseOrderService::class)->markOrdered($record);
                        Notification::make()->title('PO ditandai Dipesan ke Supplier')->success()->send();
                    }),

                Action::make('record_payment')
                    ->label('Bayar (DP/Lunas)')
                    ->color('warning')
                    ->visible(fn (PurchaseOrder $record) => $record->payment_status !== PurchaseOrderPaymentStatus::PAID
                        && $record->status !== PurchaseOrderStatus::CANCELLED
                        && (auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_KEUANGAN]) ?? false))
                    ->form(fn (PurchaseOrder $record) => [
                        Select::make('payment_type')
                            ->label('Jenis Pembayaran')
                            ->options(PurchaseOrderPaymentType::options())
                            ->default($record->payment_status === PurchaseOrderPaymentStatus::UNPAID && $record->payment_scheme === PurchaseOrderPaymentScheme::DP
                                ? PurchaseOrderPaymentType::DP->value
                                : PurchaseOrderPaymentType::SETTLEMENT->value)
                            ->required(),
                        Select::make('payment_method')
                            ->label('Metode')
                            ->options([
                                'bank_transfer' => 'Transfer Bank',
                                'cash' => 'Tunai',
                                'qris' => 'QRIS',
                            ])
                            ->default('bank_transfer')
                            ->required(),
                        TextInput::make('amount')
                            ->label('Nominal Pembayaran (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default($record->payment_status === PurchaseOrderPaymentStatus::UNPAID && $record->payment_scheme === PurchaseOrderPaymentScheme::DP
                                ? (float) $record->dp_amount
                                : $record->remaining_balance)
                            ->required(),
                        TextInput::make('reference_number')
                            ->label('Nomor Referensi / Bukti Transfer'),
                        FileUpload::make('proof_path')
                            ->label('Upload Bukti Transfer (Opsional)')
                            ->disk('local')
                            ->directory("po-payment-proofs/{$record->po_number}"),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (PurchaseOrder $record, array $data): void {
                        app(PurchaseOrderService::class)->recordPayment($record, $data, auth()->user());
                        Notification::make()->title('Pembayaran PO berhasil dicatat')->success()->send();
                    }),

                Action::make('receive_goods')
                    ->label('Terima Barang')
                    ->color('success')
                    ->visible(fn (PurchaseOrder $record) => in_array($record->status, [
                        PurchaseOrderStatus::APPROVED,
                        PurchaseOrderStatus::ORDERED,
                        PurchaseOrderStatus::PARTIAL_RECEIVED,
                    ], true) && (auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_PRODUK]) ?? false))
                    ->form(fn (PurchaseOrder $record) => [
                        TextInput::make('delivery_note_number')
                            ->label('Nomor Surat Jalan Supplier'),
                        Repeater::make('items')
                            ->label('Rincian Barang Diterima')
                            ->addable(false)
                            ->deletable(false)
                            ->columns(3)
                            ->default(
                                $record->items
                                    ->filter(fn ($item) => $item->remaining_quantity > 0)
                                    ->map(fn ($item) => [
                                        'purchase_order_item_id' => $item->id,
                                        'item_label' => "{$item->product_name}".($item->variant_label ? " ({$item->variant_label})" : '')." — Sisa: {$item->remaining_quantity}",
                                        'quantity_received' => $item->remaining_quantity,
                                    ])
                                    ->values()
                                    ->all()
                            )
                            ->schema([
                                Hidden::make('purchase_order_item_id'),
                                TextInput::make('item_label')
                                    ->label('Produk')
                                    ->disabled()
                                    ->columnSpan(2),
                                TextInput::make('quantity_received')
                                    ->label('Qty Diterima')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                            ]),
                        Textarea::make('notes')
                            ->label('Catatan Penerimaan')
                            ->rows(2),
                    ])
                    ->action(function (PurchaseOrder $record, array $data): void {
                        app(PurchaseOrderService::class)->receiveGoods(
                            $record,
                            $data['items'] ?? [],
                            auth()->user(),
                            $data['delivery_note_number'] ?? null,
                            $data['notes'] ?? null,
                        );
                        Notification::make()->title('Barang diterima & stok produk bertambah')->success()->send();
                    }),

                Action::make('pdf')
                    ->label('Cetak PO')
                    ->url(fn (PurchaseOrder $record) => route('admin.purchase-order.pdf', $record))
                    ->openUrlInNewTab(),

                Action::make('cancel')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (PurchaseOrder $record) => ! in_array($record->status, [
                        PurchaseOrderStatus::PARTIAL_RECEIVED,
                        PurchaseOrderStatus::RECEIVED,
                        PurchaseOrderStatus::CANCELLED,
                    ], true) && (auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_PRODUK]) ?? false))
                    ->form([
                        Textarea::make('reason')->label('Alasan Pembatalan')->rows(2),
                    ])
                    ->action(function (PurchaseOrder $record, array $data): void {
                        app(PurchaseOrderService::class)->cancel($record, $data['reason'] ?? null);
                        Notification::make()->title('Purchase Order dibatalkan')->warning()->send();
                    }),

                EditAction::make(),
            ]);
    }
}
