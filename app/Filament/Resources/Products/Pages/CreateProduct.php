<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\InventoryService;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        $inventory = app(InventoryService::class);
        $variants = $this->record->variants()->get();

        if ($variants->isEmpty()) {
            $inventory->logInitialStock($this->record, null, 'Stok awal saat penambahan produk', auth()->user());

            return;
        }

        foreach ($variants as $variant) {
            $inventory->logInitialStock($this->record, $variant, 'Stok awal saat penambahan varian', auth()->user());
        }
        $inventory->syncProductStockFromVariants($this->record);
    }
}
