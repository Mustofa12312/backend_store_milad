<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Supplier / Vendor')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Supplier')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('SUP-001')
                            ->maxLength(50),
                        TextInput::make('name')
                            ->label('Nama Supplier / Konveksi / Percetakan')
                            ->required()
                            ->maxLength(180),
                        TextInput::make('contact_person')
                            ->label('Nama PIC / Kontak')
                            ->maxLength(120),
                        TextInput::make('phone')
                            ->label('Nomor Telepon / WhatsApp')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('email')
                            ->email()
                            ->maxLength(150),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        Textarea::make('address')
                            ->label('Alamat Lengkap')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Rekening Pembayaran Supplier (DP & Pelunasan)')
                    ->columns(3)
                    ->schema([
                        TextInput::make('bank_name')
                            ->label('Nama Bank')
                            ->maxLength(100),
                        TextInput::make('bank_account_number')
                            ->label('Nomor Rekening')
                            ->maxLength(60),
                        TextInput::make('bank_account_holder')
                            ->label('Atas Nama')
                            ->maxLength(120),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
