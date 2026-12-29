<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $datePrefix = now()->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('ymd');

        do {
            $code = "PO-{$datePrefix}-".strtoupper(Str::random(5));
        } while (PurchaseOrder::query()->where('po_number', $code)->exists());

        $data['po_number'] = $code;
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(PurchaseOrderService::class)->recalculateTotals($this->record);
    }
}
