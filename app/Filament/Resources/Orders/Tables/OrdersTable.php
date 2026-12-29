<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('customer_name')
                    ->label('Pembeli')
                    ->searchable(),
                TextColumn::make('customer_phone')
                    ->label('WhatsApp')
                    ->searchable(),
                TextColumn::make('fulfillment_method')
                    ->label('Pengambilan')
                    ->badge()
                    ->formatStateUsing(fn (?FulfillmentMethod $state) => $state?->label() ?? '-'),
                TextColumn::make('grand_total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn (?PaymentStatus $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?PaymentStatus $state) => $state?->label() ?? '-'),
                TextColumn::make('order_status')
                    ->label('Status Pesanan')
                    ->badge()
                    ->color(fn (?OrderStatus $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?OrderStatus $state) => $state?->label() ?? '-'),
                TextColumn::make('is_preorder')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (bool $state) => $state ? 'warning' : 'gray')
                    ->formatStateUsing(fn (bool $state) => $state ? 'Pre-Order' : 'Ready'),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('order_status')
                    ->label('Status Pesanan')
                    ->options(OrderStatus::options()),
                SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options(PaymentStatus::options()),
                SelectFilter::make('fulfillment_method')
                    ->label('Pengambilan')
                    ->options(FulfillmentMethod::options()),
                SelectFilter::make('is_preorder')
                    ->label('Tipe Pesanan')
                    ->options([
                        '1' => 'Pre-Order',
                        '0' => 'Ready Stock',
                    ]),
            ])
            ->recordActions([
                Action::make('update_status')
                    ->label('Ubah Status')
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_PESANAN]) ?? false)
                    ->form(fn (Order $record) => [
                        Select::make('status')
                            ->label('Status Baru')
                            ->options(OrderStatus::options())
                            ->default($record->order_status?->value)
                            ->required(),
                        TextInput::make('shipping_courier')
                            ->label('Ekspedisi (jika dikirim)')
                            ->default($record->shipping_courier),
                        TextInput::make('tracking_number')
                            ->label('Nomor Resi')
                            ->default($record->tracking_number),
                        Textarea::make('description')
                            ->label('Catatan Riwayat Status')
                            ->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(OrderService::class)->updateStatus(
                            $record,
                            OrderStatus::from($data['status']),
                            $data['description'] ?? null,
                            auth()->user(),
                            [
                                'shipping_courier' => $data['shipping_courier'] ?? null,
                                'tracking_number' => $data['tracking_number'] ?? null,
                            ]
                        );
                        Notification::make()->title('Status pesanan diperbarui')->success()->send();
                    }),
                Action::make('invoice')
                    ->label('Invoice')
                    ->url(fn (Order $record) => route('admin.order.invoice', $record))
                    ->openUrlInNewTab(),
                Action::make('label')
                    ->label('Label')
                    ->url(fn (Order $record) => route('admin.order.label', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ]);
    }
}
