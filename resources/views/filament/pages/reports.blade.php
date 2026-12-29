<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section heading="Filter Periode Laporan">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Periode Cepat Penjualan</label>
                    <select wire:model.live="period" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        <option value="daily">Hari Ini</option>
                        <option value="weekly">7 Hari Terakhir</option>
                        <option value="monthly">Bulan Ini</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Dari Tanggal</label>
                    <input type="date" wire:model.live="fromDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Sampai Tanggal</label>
                    <input type="date" wire:model.live="toDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
            </div>
        </x-filament::section>

        @php($summary = $this->summary)

        <x-filament::section heading="Ringkasan Penjualan">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Omzet Lunas</div>
                    <div class="text-xl font-bold mt-1">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Transaksi Lunas</div>
                    <div class="text-xl font-bold mt-1">{{ $summary['paid_orders'] }}</div>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Belum Dibayar</div>
                    <div class="text-xl font-bold mt-1">{{ $summary['unpaid_orders'] }}</div>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Total Pesanan</div>
                    <div class="text-xl font-bold mt-1">{{ $summary['total_orders'] }}</div>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Ringkasan Purchase Order (Pengadaan Supplier)">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Total Dokumen PO</div>
                    <div class="text-xl font-bold mt-1">{{ $summary['po_count'] }} PO</div>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Total Nilai PO</div>
                    <div class="text-xl font-bold mt-1">Rp {{ number_format($summary['po_total'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Sudah Dibayar (DP/Lunas)</div>
                    <div class="text-xl font-bold mt-1">Rp {{ number_format($summary['po_paid'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800">
                    <div class="text-xs text-gray-500 uppercase">Sisa Tagihan Supplier</div>
                    <div class="text-xl font-bold mt-1">Rp {{ number_format($summary['po_remaining'], 0, ',', '.') }}</div>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Ekspor Laporan">
            <div class="flex flex-wrap gap-3">
                <x-filament::button wire:click="downloadSalesExcel" color="success">
                    Penjualan (Excel .xlsx)
                </x-filament::button>
                <x-filament::button wire:click="downloadSalesPdf" color="primary">
                    Penjualan (PDF)
                </x-filament::button>
                <x-filament::button wire:click="downloadInventoryExcel" color="warning">
                    Stok Produk (Excel .xlsx)
                </x-filament::button>
                <x-filament::button wire:click="downloadInventoryPdf" color="gray">
                    Stok Produk (PDF)
                </x-filament::button>
                <x-filament::button wire:click="downloadPurchaseOrdersExcel" color="info">
                    Purchase Order (Excel .xlsx)
                </x-filament::button>
                <x-filament::button wire:click="downloadPurchaseOrdersPdf" color="danger">
                    Purchase Order (PDF)
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section heading="Produk Terlaris">
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($summary['top_products'] as $product)
                    <div class="py-2 flex justify-between items-center text-sm">
                        <span>{{ $product->name }} ({{ $product->sku }})</span>
                        <span class="font-semibold">{{ $product->sold_count }} terjual</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
