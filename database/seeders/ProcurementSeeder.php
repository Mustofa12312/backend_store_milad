<?php

namespace Database\Seeders;

use App\Enums\InventoryTransactionType;
use App\Enums\PurchaseOrderPaymentScheme;
use App\Enums\PurchaseOrderPaymentStatus;
use App\Enums\PurchaseOrderPaymentType;
use App\Enums\PurchaseOrderStatus;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderPayment;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptItem;
use App\Models\Supplier;
use App\Models\User;
use App\Support\HeritageAssetGenerator;
use Illuminate\Database\Seeder;

class ProcurementSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@panyeppen.com')->first();
        $produkAdmin = User::query()->where('email', 'produk@panyeppen.com')->first() ?? $superAdmin;
        $keuanganAdmin = User::query()->where('email', 'keuangan@panyeppen.com')->first() ?? $superAdmin;

        $suppliersData = [
            [
                'code' => 'SUP-001',
                'name' => 'Konveksi Al-Barokah Pamekasan',
                'contact_person' => 'H. Abdul Karim',
                'phone' => '081230001122',
                'email' => 'order@albarokah-konveksi.example.com',
                'address' => 'Jl. Raya Palengaan KM 5, Pamekasan, Madura',
                'bank_name' => 'Bank Syariah Indonesia (BSI)',
                'bank_account_number' => '7112233445',
                'bank_account_holder' => 'CV Al-Barokah Konveksi',
                'notes' => 'Vendor utama baju koko, kaos heritage, peci, dan jaket alumni.',
                'is_active' => true,
            ],
            [
                'code' => 'SUP-002',
                'name' => 'Percetakan Turats Madura',
                'contact_person' => 'Ust. Fathurrahman',
                'phone' => '081350004455',
                'email' => 'percetakan@turats.example.com',
                'address' => 'Jl. Trunojoyo No. 88, Pamekasan, Madura',
                'bank_name' => 'Bank Mandiri',
                'bank_account_number' => '1400088990011',
                'bank_account_holder' => 'Percetakan Turats Madura',
                'notes' => 'Percetakan buku sejarah, biografi masayikh, dan mushaf Al-Quran.',
                'is_active' => true,
            ],
            [
                'code' => 'SUP-003',
                'name' => 'Pengrajin Jati Sumenep',
                'contact_person' => 'Bapak Syafiudin',
                'phone' => '081770006677',
                'email' => 'jati.sumenep@example.com',
                'address' => 'Sentra Ukir Karduluk, Sumenep, Madura',
                'bank_name' => 'BRI',
                'bank_account_number' => '009501002233501',
                'bank_account_holder' => 'Syafiudin',
                'notes' => 'Spesialis ukiran plakat jati dan bingkai kaligrafi.',
                'is_active' => true,
            ],
            [
                'code' => 'SUP-004',
                'name' => 'Studio Kuningan & Souvenir Nusantara',
                'contact_person' => 'Ibu Ratna Sari',
                'phone' => '081550009911',
                'email' => 'sales@kuningan-nusantara.example.com',
                'address' => 'Jl. Raya Mojosari No. 21, Mojokerto, Jawa Timur',
                'bank_name' => 'BCA',
                'bank_account_number' => '0881234567',
                'bank_account_holder' => 'PT Kuningan Nusantara',
                'notes' => 'Vendor pin lencana kuningan, tumbler grafir laser, dan tasbih.',
                'is_active' => true,
            ],
            [
                'code' => 'SUP-005',
                'name' => 'Sentra Tenun & Ibadah Gresik',
                'contact_person' => 'H. Mansur Hidayat',
                'phone' => '081660002233',
                'email' => 'tenun@gresikheritage.example.com',
                'address' => 'Kawasan Industri Tenun Cerme, Gresik, Jawa Timur',
                'bank_name' => 'Bank Syariah Indonesia (BSI)',
                'bank_account_number' => '7009988776',
                'bank_account_holder' => 'UD Tenun Gresik Sejahtera',
                'notes' => 'Pemasok sarung tenun songket, sajadah, dan mukena bordir.',
                'is_active' => true,
            ],
        ];

        $suppliers = [];
        foreach ($suppliersData as $supplierData) {
            $suppliers[$supplierData['code']] = Supplier::query()->updateOrCreate(
                ['code' => $supplierData['code']],
                $supplierData
            );
        }

        if (PurchaseOrder::query()->exists()) {
            return;
        }

        $products = Product::query()->with('variants')->get()->keyBy('slug');

        $poSpecs = [
            // 1. RECEIVED + PAID (FULL)
            [
                'po_number' => 'PO-261215-TRC01',
                'supplier_code' => 'SUP-002',
                'order_date' => now()->subDays(15)->toDateString(),
                'expected_date' => now()->subDays(8)->toDateString(),
                'received_date' => now()->subDays(9)->toDateString(),
                'status' => PurchaseOrderStatus::RECEIVED,
                'payment_scheme' => PurchaseOrderPaymentScheme::FULL,
                'dp_percentage' => 100,
                'shipping_cost' => 150000,
                'notes' => 'Cetakan gelombang 1 Buku Sejarah 2 Abad & Mushaf Al-Quran.',
                'items' => [
                    ['slug' => 'buku-sejarah-2-abad-panyeppen', 'variant_sku' => null, 'qty_ordered' => 100, 'qty_received' => 100, 'unit_cost' => 85000],
                    ['slug' => 'mushaf-alquran-edisi-milad', 'variant_sku' => null, 'qty_ordered' => 60, 'qty_received' => 60, 'unit_cost' => 75000],
                ],
                'payments' => [
                    ['type' => PurchaseOrderPaymentType::FULL, 'method' => 'bank_transfer', 'ratio' => 1.0, 'days_ago' => 15, 'ref' => 'TRF-MDR-261215-01', 'notes' => 'Pembayaran penuh 100% cetak buku gelombang 1'],
                ],
                'receipts' => [
                    ['receipt_number' => 'GRN-261221-TRC01', 'days_ago' => 9, 'sj' => 'SJ-TURATS/XII/001', 'notes' => 'Diterima lengkap di gudang utama dalam kondisi baik.', 'quantities' => [100, 60]],
                ],
            ],
            // 2. RECEIVED + PAID (DP 50% + SETTLEMENT 50%)
            [
                'po_number' => 'PO-261218-SNT01',
                'supplier_code' => 'SUP-005',
                'order_date' => now()->subDays(12)->toDateString(),
                'expected_date' => now()->subDays(4)->toDateString(),
                'received_date' => now()->subDays(5)->toDateString(),
                'status' => PurchaseOrderStatus::RECEIVED,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 50,
                'shipping_cost' => 200000,
                'notes' => 'Pengadaan sarung tenun songket & sajadah mihrab.',
                'items' => [
                    ['slug' => 'sarung-tenun-songket-panyeppen-edition', 'variant_sku' => 'PNY-BSN-003-DGG', 'qty_ordered' => 40, 'qty_received' => 40, 'unit_cost' => 185000],
                    ['slug' => 'sajadah-tenun-turki-motif-mihrab', 'variant_sku' => null, 'qty_ordered' => 60, 'qty_received' => 60, 'unit_cost' => 95000],
                ],
                'payments' => [
                    ['type' => PurchaseOrderPaymentType::DP, 'method' => 'bank_transfer', 'ratio' => 0.5, 'days_ago' => 12, 'ref' => 'TRF-BSI-261218-02', 'notes' => 'DP 50% saat pemesanan'],
                    ['type' => PurchaseOrderPaymentType::SETTLEMENT, 'method' => 'bank_transfer', 'ratio' => 0.5, 'days_ago' => 5, 'ref' => 'TRF-BSI-261225-09', 'notes' => 'Pelunasan 50% setelah barang diterima lengkap'],
                ],
                'receipts' => [
                    ['receipt_number' => 'GRN-261225-SNT01', 'days_ago' => 5, 'sj' => 'SJ-GRESIK/26/88', 'notes' => 'Seluruh sarung dan sajadah diterima sesuai jumlah.', 'quantities' => [40, 60]],
                ],
            ],
            // 3. PARTIAL_RECEIVED + DP_PAID
            [
                'po_number' => 'PO-261222-KVN01',
                'supplier_code' => 'SUP-001',
                'order_date' => now()->subDays(8)->toDateString(),
                'expected_date' => now()->addDays(2)->toDateString(),
                'received_date' => null,
                'status' => PurchaseOrderStatus::PARTIAL_RECEIVED,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 50,
                'shipping_cost' => 0,
                'notes' => 'Restock Kaos Rawat Cipta Hitam & Navy; pengiriman dibagi 2 kloter.',
                'items' => [
                    ['slug' => 'kaos-heritage-rawat-cipta-hitam', 'variant_sku' => 'PNY-BSN-004-L', 'qty_ordered' => 60, 'qty_received' => 35, 'unit_cost' => 80000],
                    ['slug' => 'kaos-heritage-rawat-cipta-navy', 'variant_sku' => 'PNY-BSN-005-L', 'qty_ordered' => 50, 'qty_received' => 25, 'unit_cost' => 85000],
                ],
                'payments' => [
                    ['type' => PurchaseOrderPaymentType::DP, 'method' => 'bank_transfer', 'ratio' => 0.5, 'days_ago' => 8, 'ref' => 'TRF-BSI-261222-04', 'notes' => 'DP 50% konveksi kloter 1 & 2'],
                ],
                'receipts' => [
                    ['receipt_number' => 'GRN-261226-KVN01', 'days_ago' => 4, 'sj' => 'SJ-ALBRK/XII/14', 'notes' => 'Kloter 1 tiba (35 kaos hitam L, 25 kaos navy L). Sisa menyusul.', 'quantities' => [35, 25]],
                ],
            ],
            // 4. ORDERED + DP_PAID
            [
                'po_number' => 'PO-261227-KVN02',
                'supplier_code' => 'SUP-001',
                'order_date' => now()->subDays(3)->toDateString(),
                'expected_date' => now()->addDays(4)->toDateString(),
                'received_date' => null,
                'status' => PurchaseOrderStatus::ORDERED,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 50,
                'shipping_cost' => 0,
                'notes' => 'Restock gelombang 2 Koko & Peci Milad Dua Abad (DP 50%, pelunasan saat barang tiba).',
                'items' => [
                    ['slug' => 'koko-heritage-milad-2-abad', 'variant_sku' => 'PNY-BSN-001-L-GRN', 'qty_ordered' => 50, 'qty_received' => 0, 'unit_cost' => 120000],
                    ['slug' => 'peci-songkok-beludru-emblem-2-abad', 'variant_sku' => 'PNY-BSN-002-07', 'qty_ordered' => 50, 'qty_received' => 0, 'unit_cost' => 60000],
                ],
                'payments' => [
                    ['type' => PurchaseOrderPaymentType::DP, 'method' => 'bank_transfer', 'ratio' => 0.5, 'days_ago' => 3, 'ref' => 'TRF-BSI-261227-01', 'notes' => 'Pembayaran DP 50% ke Konveksi Al-Barokah'],
                ],
                'receipts' => [],
            ],
            // 5. APPROVED + UNPAID (Urgent restock for low-stock items!)
            [
                'po_number' => 'PO-261228-JTI01',
                'supplier_code' => 'SUP-003',
                'order_date' => now()->subDays(2)->toDateString(),
                'expected_date' => now()->addDays(7)->toDateString(),
                'received_date' => null,
                'status' => PurchaseOrderStatus::APPROVED,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 40,
                'shipping_cost' => 100000,
                'notes' => 'Restock mendesak Plakat Jati & Kaligrafi Kufi karena stok di bawah batas minimum.',
                'items' => [
                    ['slug' => 'plakat-kayu-jati-ukir-monumen-2-abad', 'variant_sku' => null, 'qty_ordered' => 25, 'qty_received' => 0, 'unit_cost' => 165000],
                    ['slug' => 'kaligrafi-kufi-ayat-kursi-jati', 'variant_sku' => null, 'qty_ordered' => 15, 'qty_received' => 0, 'unit_cost' => 250000],
                ],
                'payments' => [],
                'receipts' => [],
            ],
            // 6. SUBMITTED + UNPAID
            [
                'po_number' => 'PO-261229-KNG01',
                'supplier_code' => 'SUP-004',
                'order_date' => now()->subDay()->toDateString(),
                'expected_date' => now()->addDays(10)->toDateString(),
                'received_date' => null,
                'status' => PurchaseOrderStatus::SUBMITTED,
                'payment_scheme' => PurchaseOrderPaymentScheme::FULL,
                'dp_percentage' => 100,
                'shipping_cost' => 75000,
                'notes' => 'Pengajuan penambahan stok Pin Kuningan & Tumbler Thermos.',
                'items' => [
                    ['slug' => 'pin-lencana-kuningan-emas-2-abad', 'variant_sku' => null, 'qty_ordered' => 200, 'qty_received' => 0, 'unit_cost' => 24000],
                    ['slug' => 'tumbler-stainless-heritage-500ml', 'variant_sku' => 'PNY-AKS-002-GRN', 'qty_ordered' => 50, 'qty_received' => 0, 'unit_cost' => 58000],
                ],
                'payments' => [],
                'receipts' => [],
            ],
            // 7. DRAFT + UNPAID
            [
                'po_number' => 'PO-261230-KVN03',
                'supplier_code' => 'SUP-001',
                'order_date' => now()->toDateString(),
                'expected_date' => now()->addDays(14)->toDateString(),
                'received_date' => null,
                'status' => PurchaseOrderStatus::DRAFT,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 50,
                'shipping_cost' => 0,
                'notes' => 'Draft rencana produksi Pre-Order Jaket Bomber Alumni Batch 1.',
                'items' => [
                    ['slug' => 'jaket-alumni-2-abad', 'variant_sku' => 'PNY-BSN-008-L', 'qty_ordered' => 40, 'qty_received' => 0, 'unit_cost' => 195000],
                ],
                'payments' => [],
                'receipts' => [],
            ],
            // 8. CANCELLED + UNPAID
            [
                'po_number' => 'PO-261220-JTI02',
                'supplier_code' => 'SUP-003',
                'order_date' => now()->subDays(10)->toDateString(),
                'expected_date' => now()->subDays(2)->toDateString(),
                'received_date' => null,
                'status' => PurchaseOrderStatus::CANCELLED,
                'payment_scheme' => PurchaseOrderPaymentScheme::DP,
                'dp_percentage' => 50,
                'shipping_cost' => 0,
                'notes' => 'Dibatalkan — digabung ke PO-261228-JTI01 agar ongkir lebih hemat.',
                'items' => [
                    ['slug' => 'plakat-kayu-jati-ukir-monumen-2-abad', 'variant_sku' => null, 'qty_ordered' => 10, 'qty_received' => 0, 'unit_cost' => 170000],
                ],
                'payments' => [],
                'receipts' => [],
            ],
        ];

        foreach ($poSpecs as $spec) {
            $supplier = $suppliers[$spec['supplier_code']];
            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($spec['items'] as $itemSpec) {
                /** @var Product $product */
                $product = $products[$itemSpec['slug']];
                /** @var ?ProductVariant $variant */
                $variant = $itemSpec['variant_sku']
                    ? $product->variants->firstWhere('sku', $itemSpec['variant_sku'])
                    : null;

                $lineSubtotal = round($itemSpec['qty_ordered'] * $itemSpec['unit_cost'], 2);
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'qty_ordered' => $itemSpec['qty_ordered'],
                    'qty_received' => $itemSpec['qty_received'],
                    'unit_cost' => $itemSpec['unit_cost'],
                    'subtotal' => $lineSubtotal,
                ];
            }

            $shippingCost = (float) ($spec['shipping_cost'] ?? 0);
            $grandTotal = round($subtotal + $shippingCost, 2);
            $dpPercentage = (float) $spec['dp_percentage'];
            $dpAmount = $spec['payment_scheme'] === PurchaseOrderPaymentScheme::DP
                ? round($grandTotal * ($dpPercentage / 100), 2)
                : $grandTotal;

            $paidAmount = 0.0;
            foreach ($spec['payments'] as $pSpec) {
                $paidAmount += round($grandTotal * $pSpec['ratio'], 2);
            }
            // Hindari selisih pembulatan 1 rupiah pada pelunasan
            if (count($spec['payments']) === 2 || ($spec['payments'][0]['ratio'] ?? 0) === 1.0) {
                $paidAmount = $grandTotal;
            }

            $paymentStatus = PurchaseOrderPaymentStatus::UNPAID;
            if ($paidAmount >= $grandTotal - 0.01 && $grandTotal > 0) {
                $paymentStatus = PurchaseOrderPaymentStatus::PAID;
            } elseif ($paidAmount > 0) {
                $paymentStatus = PurchaseOrderPaymentStatus::DP_PAID;
            }

            $isApproved = in_array($spec['status'], [
                PurchaseOrderStatus::APPROVED,
                PurchaseOrderStatus::ORDERED,
                PurchaseOrderStatus::PARTIAL_RECEIVED,
                PurchaseOrderStatus::RECEIVED,
            ], true);

            $po = PurchaseOrder::query()->create([
                'po_number' => $spec['po_number'],
                'supplier_id' => $supplier->id,
                'created_by' => $produkAdmin?->id,
                'approved_by' => $isApproved ? $superAdmin?->id : null,
                'approved_at' => $isApproved ? now()->parse($spec['order_date'])->addHours(2) : null,
                'order_date' => $spec['order_date'],
                'expected_date' => $spec['expected_date'],
                'received_date' => $spec['received_date'],
                'status' => $spec['status'],
                'payment_scheme' => $spec['payment_scheme'],
                'dp_percentage' => $dpPercentage,
                'dp_amount' => $dpAmount,
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'tax_total' => 0,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'notes' => $spec['notes'],
            ]);

            $createdItems = [];
            foreach ($preparedItems as $itemData) {
                /** @var Product $product */
                $product = $itemData['product'];
                /** @var ?ProductVariant $variant */
                $variant = $itemData['variant'];

                $createdItems[] = PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'variant_label' => $variant ? "{$variant->variant_name}: {$variant->variant_value}" : null,
                    'quantity_ordered' => $itemData['qty_ordered'],
                    'quantity_received' => $itemData['qty_received'],
                    'unit_cost' => $itemData['unit_cost'],
                    'subtotal' => $itemData['subtotal'],
                ]);
            }

            foreach ($spec['payments'] as $idx => $pSpec) {
                $amount = ($idx === count($spec['payments']) - 1 && $paymentStatus === PurchaseOrderPaymentStatus::PAID)
                    ? round($grandTotal - ($idx > 0 ? round($grandTotal * $spec['payments'][0]['ratio'], 2) : 0), 2)
                    : round($grandTotal * $pSpec['ratio'], 2);

                $paidAt = now()->subDays($pSpec['days_ago']);
                $proofPath = HeritageAssetGenerator::generatePaymentProofImage(
                    "po-payment-proofs/{$po->po_number}",
                    "po-pay-{$po->po_number}-".($idx + 1).'.svg',
                    'BUKTI TRANSFER SUPPLIER PO',
                    "{$po->po_number} · {$supplier->name}",
                    'Rp '.number_format($amount, 0, ',', '.'),
                    $pSpec['ref'],
                    $paidAt->format('d M Y H:i').' WIB'
                );

                PurchaseOrderPayment::query()->create([
                    'purchase_order_id' => $po->id,
                    'payment_type' => $pSpec['type'],
                    'payment_method' => $pSpec['method'],
                    'amount' => $amount,
                    'paid_at' => $paidAt,
                    'reference_number' => $pSpec['ref'],
                    'proof_path' => $proofPath,
                    'notes' => $pSpec['notes'],
                    'recorded_by' => $keuanganAdmin?->id,
                ]);
            }

            foreach ($spec['receipts'] as $rSpec) {
                $receivedAt = now()->subDays($rSpec['days_ago']);
                $receipt = PurchaseOrderReceipt::query()->create([
                    'receipt_number' => $rSpec['receipt_number'],
                    'purchase_order_id' => $po->id,
                    'received_by' => $produkAdmin?->id,
                    'received_at' => $receivedAt,
                    'delivery_note_number' => $rSpec['sj'],
                    'notes' => $rSpec['notes'],
                ]);

                foreach ($rSpec['quantities'] as $i => $qtyReceived) {
                    if ($qtyReceived <= 0 || ! isset($createdItems[$i])) {
                        continue;
                    }

                    $poItem = $createdItems[$i];
                    PurchaseOrderReceiptItem::query()->create([
                        'purchase_order_receipt_id' => $receipt->id,
                        'purchase_order_item_id' => $poItem->id,
                        'quantity_received' => $qtyReceived,
                        'notes' => null,
                    ]);

                    $currentStock = $poItem->product_variant_id
                        ? (int) ProductVariant::query()->whereKey($poItem->product_variant_id)->value('stock')
                        : (int) Product::query()->whereKey($poItem->product_id)->value('stock');

                    InventoryTransaction::query()->create([
                        'product_id' => $poItem->product_id,
                        'product_variant_id' => $poItem->product_variant_id,
                        'purchase_order_id' => $po->id,
                        'type' => InventoryTransactionType::IN,
                        'quantity' => $qtyReceived,
                        'stock_before' => max(0, $currentStock - $qtyReceived),
                        'stock_after' => $currentStock,
                        'note' => "Penerimaan PO {$po->po_number} ({$receipt->receipt_number})".($poItem->variant_label ? " - {$poItem->variant_label}" : ''),
                        'created_by' => $produkAdmin?->id,
                        'created_at' => $receivedAt,
                        'updated_at' => $receivedAt,
                    ]);
                }
            }
        }
    }
}
