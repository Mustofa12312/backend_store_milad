<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireOverdueOrdersCommand extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Kedaluwarsakan pesanan belum dibayar yang melewati batas waktu dan lepaskan reservasi stok';

    public function handle(OrderService $orderService): int
    {
        $expiredCount = $orderService->expireOverdueOrders();
        $this->info("Pesanan kedaluwarsa diproses: {$expiredCount}");

        return self::SUCCESS;
    }
}
