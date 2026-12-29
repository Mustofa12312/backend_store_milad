<?php

namespace App\Filament\Resources\InventoryTransactions;

use App\Enums\UserRole;
use App\Filament\Resources\InventoryTransactions\Pages\ListInventoryTransactions;
use App\Filament\Resources\InventoryTransactions\Tables\InventoryTransactionsTable;
use App\Models\InventoryTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InventoryTransactionResource extends Resource
{
    protected static ?string $model = InventoryTransaction::class;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog & Stok';

    protected static ?string $navigationLabel = 'Riwayat Stok';

    protected static ?string $modelLabel = 'Riwayat Stok';

    protected static ?string $pluralModelLabel = 'Riwayat Stok';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([UserRole::SUPER_ADMIN, UserRole::ADMIN_PRODUK]) ?? false;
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
        return InventoryTransactionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventoryTransactions::route('/'),
        ];
    }
}
