<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('order_number')
                    ->required(),
                Select::make('coupon_id')
                    ->relationship('coupon', 'id'),
                TextInput::make('coupon_code'),
                TextInput::make('customer_name')
                    ->required(),
                TextInput::make('customer_phone')
                    ->tel()
                    ->required(),
                TextInput::make('customer_email')
                    ->email(),
                Select::make('fulfillment_method')
                    ->options(FulfillmentMethod::class)
                    ->required(),
                Textarea::make('shipping_address')
                    ->columnSpanFull(),
                TextInput::make('subtotal')
                    ->required()
                    ->numeric(),
                TextInput::make('discount_total')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('shipping_cost')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('$'),
                TextInput::make('grand_total')
                    ->required()
                    ->numeric(),
                Select::make('order_status')
                    ->options(OrderStatus::class)
                    ->default('PENDING_PAYMENT')
                    ->required(),
                Select::make('payment_status')
                    ->options(PaymentStatus::class)
                    ->default('UNPAID')
                    ->required(),
                Textarea::make('notes')
                    ->columnSpanFull(),
                TextInput::make('tracking_number'),
                TextInput::make('shipping_courier'),
                TextInput::make('idempotency_key'),
                Toggle::make('stock_deducted')
                    ->required(),
                Toggle::make('stock_released')
                    ->required(),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
