<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        @if ($errors->any())
            <div class="rounded-lg border border-danger-600 p-4 text-sm text-danger-600">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <x-filament::section heading="Identitas & Kontak Toko">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium mb-1">Nama Toko</label>
                    <input type="text" wire:model="store_name" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" required />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tagline</label>
                    <input type="text" wire:model="store_tagline" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Nomor WhatsApp Admin (628...)</label>
                    <input type="text" wire:model="store_whatsapp" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" required />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Email Toko</label>
                    <input type="email" wire:model="store_email" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Alamat Pondok Pesantren</label>
                    <textarea wire:model="store_address" rows="2" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Informasi Lokasi Pengambilan (Pickup)</label>
                    <input type="text" wire:model="pickup_location_info" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div class="md:col-span-2 pt-2 space-y-2">
                    <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                        <input type="checkbox" wire:model="order_tracking_enabled" class="rounded border-gray-300" />
                        <span>Aktifkan Halaman Lacak Pesanan Publik (/tracking)</span>
                    </label>
                    <br>
                    <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                        <input type="checkbox" wire:model="whatsapp_checkout_enabled" class="rounded border-gray-300" />
                        <span>Aktifkan Opsi Beli Lewat WhatsApp Panitia</span>
                    </label>
                    <br>
                    <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                        <input type="checkbox" wire:model="qris_enabled" class="rounded border-gray-300" />
                        <span>Aktifkan Pembayaran QRIS (baru tampil ke pembeli setelah gambar QRIS diunggah)</span>
                    </label>
                    <br>
                    <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                        <input type="checkbox" wire:model="promo_banner_enabled" class="rounded border-gray-300" />
                        <span>Aktifkan Banner Pengumuman Promo di Atas Website</span>
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Label Banner Promo</label>
                    <input type="text" wire:model="promo_banner_label" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Teks Banner Promo</label>
                    <input type="text" wire:model="promo_banner_text" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Pembayaran & Pengiriman Pelanggan">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Tarif Ongkir Flat (Rp)</label>
                    <input type="text" inputmode="numeric" x-data x-mask:dynamic="{{ \App\Support\Rupiah::MASK }}" wire:model="shipping_flat_rate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Batas Waktu Pembayaran (Jam)</label>
                    <input type="number" wire:model="payment_expiry_hours" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Nama Merchant QRIS</label>
                    <input type="text" wire:model="qris_merchant_name" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-medium mb-1">Daftar Rekening Bank (JSON)</label>
                    <textarea wire:model="bank_accounts_json" rows="4" class="w-full font-mono text-xs rounded-lg border-gray-300 dark:bg-gray-800"></textarea>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section heading="Pengaturan Pengadaan & Purchase Order (PO)">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium mb-1">Default Persentase DP PO (%)</label>
                    <input type="number" min="1" max="100" wire:model="po_default_dp_percentage" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Catatan / Syarat Standar PO</label>
                    <textarea wire:model="po_terms" rows="2" class="w-full rounded-lg border-gray-300 dark:bg-gray-800" placeholder="Barang dikirim sesuai spesifikasi dan jumlah PO, pelunasan dilakukan setelah serah terima barang."></textarea>
                </div>
            </div>
        </x-filament::section>

        <div>
            <x-filament::button type="submit" color="primary">
                Simpan Pengaturan
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
