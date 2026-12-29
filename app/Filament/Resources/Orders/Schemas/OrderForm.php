<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pesanan')
                    ->columns(3)
                    ->schema([
                        TextInput::make('order_number')->label('No. Pesanan')->disabled(),
                        Select::make('order_status')
                            ->label('Status Pesanan (ubah via aksi Ubah Status)')
                            ->options(OrderStatus::options())
                            ->disabled(),
                        Select::make('payment_status')
                            ->label('Status Pembayaran')
                            ->options(PaymentStatus::options())
                            ->disabled(),
                        TextInput::make('customer_name')->label('Nama Pembeli')->disabled(),
                        TextInput::make('customer_phone')->label('WhatsApp')->disabled(),
                        TextInput::make('customer_email')->label('Email')->disabled(),
                        Select::make('fulfillment_method')
                            ->label('Metode Pengambilan')
                            ->options(FulfillmentMethod::options())
                            ->disabled(),
                        TextInput::make('shipping_courier')->label('Ekspedisi'),
                        TextInput::make('tracking_number')->label('Nomor Resi'),
                        Textarea::make('shipping_address')
                            ->label('Alamat Pengiriman')
                            ->disabled()
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Catatan Pembeli')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Section::make('Ringkasan Tagihan')
                    ->columns(4)
                    ->schema([
                        TextInput::make('subtotal')->prefix('Rp')->disabled(),
                        TextInput::make('discount_total')->label('Diskon')->prefix('Rp')->disabled(),
                        TextInput::make('shipping_cost')->label('Ongkir')->prefix('Rp')->disabled(),
                        TextInput::make('grand_total')->label('Total Tagihan')->prefix('Rp')->disabled(),
                    ]),

                Section::make('Item Pesanan')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->addable(false)
                            ->deletable(false)
                            ->columns(4)
                            ->schema([
                                TextInput::make('product_name')->label('Produk')->disabled(),
                                TextInput::make('sku')->label('SKU')->disabled(),
                                TextInput::make('quantity')->label('Qty')->disabled(),
                                TextInput::make('subtotal')->label('Subtotal')->prefix('Rp')->disabled(),
                            ]),
                    ]),
            ]);
    }
}
