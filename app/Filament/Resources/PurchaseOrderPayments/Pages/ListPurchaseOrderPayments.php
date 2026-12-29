<?php

namespace App\Filament\Resources\PurchaseOrderPayments\Pages;

use App\Filament\Resources\PurchaseOrderPayments\PurchaseOrderPaymentResource;
use Filament\Resources\Pages\ListRecords;

class ListPurchaseOrderPayments extends ListRecords
{
    protected static string $resource = PurchaseOrderPaymentResource::class;
}
