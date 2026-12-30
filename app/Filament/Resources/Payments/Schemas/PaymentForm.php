<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Filament\Forms\MoneyInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                MoneyInput::make('amount')->disabled(),
                TextInput::make('rejection_reason')->disabled(),
            ]);
    }
}
