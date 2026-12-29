<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('order.customer_name')
                    ->label('Pembeli')
                    ->searchable(),
                TextColumn::make('payment_method')
                    ->label('Metode')
                    ->formatStateUsing(fn (?PaymentMethod $state) => $state?->label() ?? '-'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?PaymentStatus $state) => $state?->color() ?? 'gray')
                    ->formatStateUsing(fn (?PaymentStatus $state) => $state?->label() ?? '-'),
                TextColumn::make('verifier.name')
                    ->label('Diverifikasi Oleh')
                    ->placeholder('-'),
                TextColumn::make('verified_at')
                    ->label('Waktu Verifikasi')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta'))
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PaymentStatus::options()),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->label('Lihat Bukti')
                    ->color('info')
                    ->visible(fn (Payment $record) => (bool) $record->proof_path)
                    ->url(fn (Payment $record) => route('admin.payment.proof', $record))
                    ->openUrlInNewTab(),
                Action::make('verify')
                    ->label('Setujui')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Payment $record) => in_array($record->status, [
                        PaymentStatus::WAITING_VERIFICATION,
                        PaymentStatus::UNPAID,
                        PaymentStatus::REJECTED,
                    ], true))
                    ->form([
                        Textarea::make('notes')->label('Catatan Verifikasi')->rows(2),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        app(PaymentService::class)->verify($record, auth()->user(), $data['notes'] ?? null);
                        Notification::make()->title('Pembayaran disetujui')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (Payment $record) => in_array($record->status, [
                        PaymentStatus::WAITING_VERIFICATION,
                        PaymentStatus::UNPAID,
                    ], true))
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->minLength(5)
                            ->rows(3),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        app(PaymentService::class)->reject($record, auth()->user(), $data['reason']);
                        Notification::make()->title('Pembayaran ditolak')->warning()->send();
                    }),
            ]);
    }
}
