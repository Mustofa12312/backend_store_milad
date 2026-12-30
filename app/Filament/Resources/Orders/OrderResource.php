<?php

namespace App\Filament\Resources\Orders;

use App\Enums\UserRole;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\RelationManagers\StatusHistoriesRelationManager;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?string $navigationLabel = 'Pesanan';

    protected static ?string $modelLabel = 'Pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationBadge(): ?string
    {
        $count = Order::query()
            ->whereIn('order_status', [\App\Enums\OrderStatus::PENDING_PAYMENT, \App\Enums\OrderStatus::WAITING_VERIFICATION])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([
            UserRole::SUPER_ADMIN,
            UserRole::ADMIN_PESANAN,
            UserRole::ADMIN_KEUANGAN,
        ]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Deleting would lose the payment history and leave stock reserved. Cancel orders instead. */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return OrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StatusHistoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
