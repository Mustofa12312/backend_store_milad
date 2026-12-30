<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (PurchaseOrder $record) => $record->isEditable()),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return parent::form($schema)->disabled(fn () => ! $this->getRecord()->isEditable());
    }

    protected function getFormActions(): array
    {
        return $this->getRecord()->isEditable() ? parent::getFormActions() : [];
    }

    protected function beforeSave(): void
    {
        if (! $this->getRecord()->fresh()->isEditable()) {
            Notification::make()
                ->title('PO yang sudah disetujui, dipesan, atau dibayar tidak dapat diubah')
                ->danger()
                ->send();

            $this->halt();
        }
    }

    protected function afterSave(): void
    {
        app(PurchaseOrderService::class)->recalculateTotals($this->record);
    }
}
