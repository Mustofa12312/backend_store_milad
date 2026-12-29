<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReceiptsRelationManager extends RelationManager
{
    protected static string $relationship = 'receipts';

    protected static ?string $title = 'Riwayat Penerimaan Barang (GRN)';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('receipt_number')
            ->columns([
                TextColumn::make('receipt_number')->label('No. Penerimaan')->searchable(),
                TextColumn::make('received_at')
                    ->label('Waktu Diterima')
                    ->dateTime('d M Y H:i', config('app.display_timezone', 'Asia/Jakarta')),
                TextColumn::make('delivery_note_number')->label('No. Surat Jalan')->placeholder('-'),
                TextColumn::make('receiver.name')->label('Diterima Oleh')->placeholder('-'),
                TextColumn::make('notes')->label('Catatan')->wrap()->placeholder('-'),
            ]);
    }
}
