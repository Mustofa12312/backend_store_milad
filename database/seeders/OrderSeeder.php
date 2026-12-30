<?php

namespace Database\Seeders;

use App\Enums\FulfillmentMethod;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\HeritageAssetGenerator;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::query()->exists()) {
            return;
        }

        $superAdmin = User::query()->where('email', 'superadmin@panyeppen.com')->first();
        $pesananAdmin = User::query()->where('email', 'pesanan@panyeppen.com')->first() ?? $superAdmin;
        $keuanganAdmin = User::query()->where('email', 'keuangan@panyeppen.com')->first() ?? $superAdmin;
        $produkAdmin = User::query()->where('email', 'produk@panyeppen.com')->first() ?? $superAdmin;

        $products = Product::query()->with('variants')->get()->keyBy('slug');
        $coupons = Coupon::query()->get()->keyBy('code');

        $ordersSpec = [
            [
                'order_number' => 'PNY-261224-A8F31',
                'customer_name' => 'Ustadz Ahmad Fauzi',
                'customer_phone' => '6281234567890',
                'customer_email' => 'ahmad.fauzi@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => 'MILAD2ABAD',
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::COMPLETED,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Diambil saat pembukaan acara Milad 2 Abad.',
                'created_at' => now()->subDays(6)->setTime(9, 15),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'koko-heritage-milad-2-abad', 'variant_sku' => 'PNY-BSN-001-L-GRN', 'qty' => 1],
                    ['slug' => 'buku-sejarah-2-abad-panyeppen', 'variant_sku' => null, 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261225-B4K12',
                'customer_name' => 'H. Moh. Ridwan Karim',
                'customer_phone' => '6281330112233',
                'customer_email' => 'ridwan.karim@example.com',
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Jl. Diponegoro No. 45, Kel. Barurambat Kota, Kec. Pamekasan, Kab. Pamekasan 69317',
                'shipping_courier' => 'JNE Reguler',
                'tracking_number' => 'JNE882612250019',
                'coupon_code' => 'ALUMNI20',
                'payment_method' => PaymentMethod::QRIS,
                'order_status' => OrderStatus::COMPLETED,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Mohon dipacking kardus rapi untuk hadiah.',
                'created_at' => now()->subDays(5)->setTime(14, 30),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'hampers-eksklusif-alumni-milad-2-abad', 'variant_sku' => 'PNY-BND-001-STD', 'qty' => 1],
                    ['slug' => 'pin-lencana-kuningan-emas-2-abad', 'variant_sku' => null, 'qty' => 2],
                ],
            ],
            [
                'order_number' => 'PNY-261226-C7M09',
                'customer_name' => 'Siti Aminah Zubair',
                'customer_phone' => '6285234561199',
                'customer_email' => 'siti.aminah@example.com',
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Perum Pondok Indah Blok C-12, Kec. Tambaksari, Kota Surabaya 60136',
                'shipping_courier' => 'J&T Express',
                'tracking_number' => 'JT202612260081',
                'coupon_code' => null,
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::COMPLETED,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Alumni putri angkatan 2012.',
                'created_at' => now()->subDays(4)->setTime(10, 45),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'mukena-sutera-bordir-panyeppen', 'variant_sku' => null, 'qty' => 1],
                    ['slug' => 'sajadah-tenun-turki-motif-mihrab', 'variant_sku' => null, 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261227-D2P44',
                'customer_name' => 'KH. Abdurrahman Syahid',
                'customer_phone' => '6281703344556',
                'customer_email' => null,
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => null,
                'payment_method' => PaymentMethod::WHATSAPP,
                'order_status' => OrderStatus::COMPLETED,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Konfirmasi langsung via WA bendahara panitia.',
                'created_at' => now()->subDays(3)->setTime(16, 10),
                'has_proof' => false,
                'items' => [
                    ['slug' => 'sarung-tenun-songket-panyeppen-edition', 'variant_sku' => 'PNY-BSN-003-DGG', 'qty' => 2],
                    ['slug' => 'peci-songkok-beludru-emblem-2-abad', 'variant_sku' => 'PNY-BSN-002-07', 'qty' => 2],
                ],
            ],
            [
                'order_number' => 'PNY-261228-E5R88',
                'customer_name' => 'Dr. H. Zainal Abidin',
                'customer_phone' => '6281188990022',
                'customer_email' => 'zainal.abidin@example.com',
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Jl. Kaliurang KM 7,5 No. 18, Sleman, DI Yogyakarta 55281',
                'shipping_courier' => 'SiCepat BEST',
                'tracking_number' => 'SCP992026122801',
                'coupon_code' => 'HAULAKBAR25',
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::SHIPPED,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Mohon bubble wrap ekstra untuk plakat.',
                'created_at' => now()->subDays(2)->setTime(11, 20),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'hampers-eksklusif-alumni-milad-2-abad', 'variant_sku' => 'PNY-BND-001-VIP', 'qty' => 1],
                    ['slug' => 'tumbler-stainless-heritage-500ml', 'variant_sku' => 'PNY-AKS-002-GRN', 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261229-F9T15',
                'customer_name' => 'Ustadzah Nurul Hidayah',
                'customer_phone' => '6287855667788',
                'customer_email' => 'nurul.hidayah@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => null,
                'payment_method' => PaymentMethod::QRIS,
                'order_status' => OrderStatus::READY_FOR_PICKUP,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Akan diambil oleh wali santri kamar Khadijah.',
                'created_at' => now()->subDay()->setTime(13, 5),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'kaos-heritage-rawat-cipta-putih', 'variant_sku' => 'PNY-BSN-006-M', 'qty' => 2],
                    ['slug' => 'mushaf-alquran-edisi-milad', 'variant_sku' => null, 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261229-G3V71',
                'customer_name' => 'M. Syamsul Arifin',
                'customer_phone' => '6285644332211',
                'customer_email' => 'syamsul.arifin@example.com',
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Jl. Soekarno Hatta No. 102, Lowokwaru, Kota Malang 65141',
                'coupon_code' => 'MILAD2ABAD',
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::PROCESSING,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Pesanan Pre-Order jaket alumni dan biografi masayikh.',
                'created_at' => now()->subDay()->setTime(19, 40),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'jaket-alumni-2-abad', 'variant_sku' => 'PNY-BSN-008-L', 'qty' => 2],
                    ['slug' => 'biografi-masayikh-sanad-panyeppen', 'variant_sku' => null, 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261230-H1W02',
                'customer_name' => 'Achmad Muzakki',
                'customer_phone' => '6281911223344',
                'customer_email' => 'muzakki@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => 'SANTRIHEMAT',
                'payment_method' => PaymentMethod::QRIS,
                'order_status' => OrderStatus::PROCESSING,
                'payment_status' => PaymentStatus::PAID,
                'notes' => 'Diambil sore ini di stand halaman masjid.',
                'created_at' => now()->subHours(6),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'kaos-heritage-rawat-cipta-hitam', 'variant_sku' => 'PNY-BSN-004-L', 'qty' => 1],
                    ['slug' => 'tasbih-kayu-cendana-99-butir', 'variant_sku' => null, 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261230-J6X23',
                'customer_name' => 'H. Badrus Sholeh',
                'customer_phone' => '6281299887766',
                'customer_email' => 'badrus.sholeh@example.com',
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Jl. KH. Moh. Kholil No. 27, Demangan, Kab. Bangkalan 69115',
                'coupon_code' => null,
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::WAITING_VERIFICATION,
                'payment_status' => PaymentStatus::WAITING_VERIFICATION,
                'notes' => 'Sudah transfer ke BSI a.n. Panitia Milad.',
                'created_at' => now()->subHours(3),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'kaos-heritage-rawat-cipta-navy', 'variant_sku' => 'PNY-BSN-005-L', 'qty' => 2],
                    ['slug' => 'peci-songkok-beludru-emblem-2-abad', 'variant_sku' => 'PNY-BSN-002-08', 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261230-K8Y54',
                'customer_name' => 'Farida Hanum',
                'customer_phone' => '6282133445566',
                'customer_email' => 'farida.hanum@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => null,
                'payment_method' => PaymentMethod::QRIS,
                'order_status' => OrderStatus::WAITING_VERIFICATION,
                'payment_status' => PaymentStatus::WAITING_VERIFICATION,
                'notes' => 'Mohon segera diverifikasi, mau diambil besok pagi.',
                'created_at' => now()->subHours(2),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'plakat-kayu-jati-ukir-monumen-2-abad', 'variant_sku' => null, 'qty' => 1],
                    ['slug' => 'pin-lencana-kuningan-emas-2-abad', 'variant_sku' => null, 'qty' => 2],
                ],
            ],
            [
                'order_number' => 'PNY-261230-L4Z90',
                'customer_name' => 'Imam Ghazali Putra',
                'customer_phone' => '6285712340987',
                'customer_email' => 'imam.ghazali@example.com',
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Jl. Raya Camplong No. 110, Kab. Sampang 69281',
                'coupon_code' => null,
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::PENDING_PAYMENT,
                'payment_status' => PaymentStatus::REJECTED,
                'rejection_reason' => 'Nominal transfer pada struk terpotong dan tanggal tidak terbaca. Mohon unggah ulang foto struk penuh.',
                'notes' => 'Kirim ke rumah dekat kantor pos Camplong.',
                'created_at' => now()->subHours(4),
                'has_proof' => true,
                'items' => [
                    ['slug' => 'kaos-santri-walking-club-blue', 'variant_sku' => 'PNY-BSN-007-M', 'qty' => 1],
                    ['slug' => 'tumbler-stainless-heritage-500ml', 'variant_sku' => 'PNY-AKS-002-BLK', 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261230-M2Q67',
                'customer_name' => 'H. Lukman Hakim',
                'customer_phone' => '6281355449988',
                'customer_email' => 'lukman.hakim@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => null,
                'payment_method' => PaymentMethod::WHATSAPP,
                'order_status' => OrderStatus::PENDING_PAYMENT,
                'payment_status' => PaymentStatus::UNPAID,
                'notes' => 'Pre-Order jas almamater ukuran XL untuk acara puncak.',
                'created_at' => now()->subHour(),
                'has_proof' => false,
                'items' => [
                    ['slug' => 'jas-almamater-milad-2-abad', 'variant_sku' => 'PNY-BSN-009-XL', 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261227-N5C31',
                'customer_name' => 'Taufiqurrahman',
                'customer_phone' => '6285334455667',
                'customer_email' => null,
                'fulfillment_method' => FulfillmentMethod::SHIPPING,
                'shipping_address' => 'Jl. Trunojoyo Gang II No. 9, Kab. Sumenep 69416',
                'coupon_code' => null,
                'payment_method' => PaymentMethod::BANK_TRANSFER,
                'order_status' => OrderStatus::CANCELLED,
                'payment_status' => PaymentStatus::UNPAID,
                'notes' => 'Dibatalkan pembeli karena salah pilih ukuran.',
                'created_at' => now()->subDays(3)->setTime(15, 0),
                'has_proof' => false,
                'items' => [
                    ['slug' => 'kaos-heritage-rawat-cipta-hitam', 'variant_sku' => 'PNY-BSN-004-M', 'qty' => 1],
                ],
            ],
            [
                'order_number' => 'PNY-261226-P7E18',
                'customer_name' => 'Samsul Hadi',
                'customer_phone' => '6282233441100',
                'customer_email' => 'samsul.hadi@example.com',
                'fulfillment_method' => FulfillmentMethod::PICKUP,
                'shipping_address' => null,
                'coupon_code' => null,
                'payment_method' => PaymentMethod::QRIS,
                'order_status' => OrderStatus::EXPIRED,
                'payment_status' => PaymentStatus::EXPIRED,
                'notes' => null,
                'created_at' => now()->subDays(4)->setTime(8, 0),
                'has_proof' => false,
                'items' => [
                    ['slug' => 'kaligrafi-kufi-ayat-kursi-jati', 'variant_sku' => null, 'qty' => 1],
                ],
            ],
        ];

        foreach ($ordersSpec as $spec) {
            $subtotal = 0.0;
            $resolvedItems = [];

            foreach ($spec['items'] as $itemSpec) {
                /** @var Product $product */
                $product = $products[$itemSpec['slug']];
                /** @var ?ProductVariant $variant */
                $variant = $itemSpec['variant_sku']
                    ? $product->variants->firstWhere('sku', $itemSpec['variant_sku'])
                    : null;

                $unitPrice = $product->effective_price + ($variant ? (float) $variant->price_adjustment : 0.0);
                $qty = (int) $itemSpec['qty'];
                $lineSubtotal = round($unitPrice * $qty, 2);
                $subtotal += $lineSubtotal;

                $isPreorderItem = $product->isPreorderActiveFor($variant);

                $resolvedItems[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                    'is_preorder' => $isPreorderItem,
                    'preorder_estimate' => $isPreorderItem ? $product->preorder_estimate : null,
                ];
            }

            $coupon = ! empty($spec['coupon_code']) ? ($coupons[$spec['coupon_code']] ?? null) : null;
            $discountTotal = $coupon ? $coupon->calculateDiscount($subtotal) : 0.0;
            $shippingCost = $spec['fulfillment_method'] === FulfillmentMethod::SHIPPING ? 25000.0 : 0.0;
            $grandTotal = max(0.0, round($subtotal - $discountTotal + $shippingCost, 2));

            $hasPreorder = collect($resolvedItems)->contains('is_preorder', true);
            $preorderEstimate = collect($resolvedItems)
                ->where('is_preorder', true)
                ->pluck('preorder_estimate')
                ->filter()
                ->unique()
                ->implode(' / ') ?: null;

            $isPaid = $spec['payment_status'] === PaymentStatus::PAID;
            $isReleased = in_array($spec['order_status'], [OrderStatus::CANCELLED, OrderStatus::EXPIRED], true);
            $createdAt = $spec['created_at'];

            $order = Order::query()->create([
                'order_number' => $spec['order_number'],
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'customer_name' => $spec['customer_name'],
                'customer_phone' => $spec['customer_phone'],
                'customer_email' => $spec['customer_email'],
                'fulfillment_method' => $spec['fulfillment_method'],
                'shipping_address' => $spec['shipping_address'],
                'shipping_courier' => $spec['shipping_courier'] ?? null,
                'tracking_number' => $spec['tracking_number'] ?? null,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'order_status' => $spec['order_status'],
                'payment_status' => $spec['payment_status'],
                'is_preorder' => $hasPreorder,
                'preorder_estimate' => $preorderEstimate,
                'notes' => $spec['notes'],
                'stock_deducted' => $isPaid,
                'stock_released' => $isReleased,
                'expires_at' => $createdAt->copy()->addHours(24),
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addHours(1),
            ]);

            foreach ($resolvedItems as $resolved) {
                /** @var Product $product */
                $product = $resolved['product'];
                /** @var ?ProductVariant $variant */
                $variant = $resolved['variant'];
                $qty = $resolved['quantity'];

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'variant_snapshot' => $variant ? [$variant->variant_name => $variant->variant_value] : null,
                    'price' => $resolved['unit_price'],
                    'quantity' => $qty,
                    'subtotal' => $resolved['line_subtotal'],
                    'is_preorder' => $resolved['is_preorder'],
                    'preorder_estimate' => $resolved['preorder_estimate'],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                if ($resolved['is_preorder']) {
                    if (! $isReleased) {
                        $product->increment('preorder_count', $qty);
                    }
                    continue;
                }

                if (in_array($spec['order_status'], [OrderStatus::PENDING_PAYMENT, OrderStatus::WAITING_VERIFICATION], true)) {
                    $before = $variant ? $variant->available_stock : $product->available_stock;
                    if ($variant) {
                        $variant->increment('reserved_stock', $qty);
                    }
                    $product->increment('reserved_stock', $qty);

                    InventoryTransaction::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'order_id' => $order->id,
                        'type' => InventoryTransactionType::RESERVE,
                        'quantity' => -$qty,
                        'stock_before' => $before,
                        'stock_after' => max(0, $before - $qty),
                        'note' => "Reservasi pesanan {$order->order_number}",
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                } elseif ($isPaid) {
                    $currentStock = $variant ? (int) $variant->stock : (int) $product->stock;
                    InventoryTransaction::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'order_id' => $order->id,
                        'type' => InventoryTransactionType::OUT,
                        'quantity' => -$qty,
                        'stock_before' => $currentStock + $qty,
                        'stock_after' => $currentStock,
                        'note' => "Pengurangan stok final pembayaran disetujui ({$order->order_number})",
                        'created_by' => $keuanganAdmin?->id,
                        'created_at' => $createdAt->copy()->addMinutes(45),
                        'updated_at' => $createdAt->copy()->addMinutes(45),
                    ]);
                } elseif ($isReleased) {
                    $currentAvailable = $variant ? $variant->available_stock : $product->available_stock;
                    InventoryTransaction::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'order_id' => $order->id,
                        'type' => InventoryTransactionType::RESERVE,
                        'quantity' => -$qty,
                        'stock_before' => $currentAvailable,
                        'stock_after' => max(0, $currentAvailable - $qty),
                        'note' => "Reservasi pesanan {$order->order_number}",
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                    InventoryTransaction::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'order_id' => $order->id,
                        'type' => InventoryTransactionType::RELEASE,
                        'quantity' => $qty,
                        'stock_before' => max(0, $currentAvailable - $qty),
                        'stock_after' => $currentAvailable,
                        'note' => "Pelepasan reservasi ({$order->order_number}): {$spec['order_status']->label()}",
                        'created_by' => $pesananAdmin?->id,
                        'created_at' => $createdAt->copy()->addHours(2),
                        'updated_at' => $createdAt->copy()->addHours(2),
                    ]);
                }
            }

            if ($coupon) {
                $coupon->increment('used_count');
                CouponUsage::query()->create([
                    'coupon_id' => $coupon->id,
                    'order_id' => $order->id,
                    'discount_amount' => $discountTotal,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            $proofPath = null;
            if (! empty($spec['has_proof'])) {
                $proofPath = HeritageAssetGenerator::generatePaymentProofImage(
                    "payment-proofs/{$order->order_number}",
                    "proof-{$order->order_number}.svg",
                    $spec['payment_method'] === PaymentMethod::QRIS ? 'BUKTI PEMBAYARAN QRIS' : 'BUKTI TRANSFER BANK',
                    "{$order->order_number} · {$order->customer_name}",
                    'Rp '.number_format($grandTotal, 0, ',', '.'),
                    'REF-'.strtoupper(substr(md5($order->order_number), 0, 10)),
                    $createdAt->format('d M Y H:i').' WIB'
                );
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'payment_method' => $spec['payment_method'],
                'amount' => $grandTotal,
                'proof_path' => $proofPath,
                'proof_original_name' => $proofPath ? basename($proofPath) : null,
                'status' => $spec['payment_status'],
                'verified_by' => in_array($spec['payment_status'], [PaymentStatus::PAID, PaymentStatus::REJECTED], true)
                    ? $keuanganAdmin?->id
                    : null,
                'verified_at' => in_array($spec['payment_status'], [PaymentStatus::PAID, PaymentStatus::REJECTED], true)
                    ? $createdAt->copy()->addMinutes(45)
                    : null,
                'rejection_reason' => $spec['rejection_reason'] ?? null,
                'notes' => $spec['notes'],
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addMinutes(45),
            ]);

            PaymentLog::query()->create([
                'payment_id' => $payment->id,
                'action' => 'CREATED',
                'status' => PaymentStatus::UNPAID->value,
                'note' => "Tagihan dibuat dengan metode {$spec['payment_method']->label()}.",
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($proofPath) {
                PaymentLog::query()->create([
                    'payment_id' => $payment->id,
                    'action' => 'PROOF_UPLOADED',
                    'status' => PaymentStatus::WAITING_VERIFICATION->value,
                    'note' => 'Pembeli mengunggah bukti pembayaran.',
                    'proof_path' => $proofPath,
                    'created_at' => $createdAt->copy()->addMinutes(20),
                    'updated_at' => $createdAt->copy()->addMinutes(20),
                ]);
            }

            if ($spec['payment_status'] === PaymentStatus::PAID) {
                PaymentLog::query()->create([
                    'payment_id' => $payment->id,
                    'action' => 'VERIFIED',
                    'status' => PaymentStatus::PAID->value,
                    'note' => 'Mutasi pembayaran terverifikasi oleh admin keuangan.',
                    'proof_path' => $proofPath,
                    'acted_by' => $keuanganAdmin?->id,
                    'created_at' => $createdAt->copy()->addMinutes(45),
                    'updated_at' => $createdAt->copy()->addMinutes(45),
                ]);
            } elseif ($spec['payment_status'] === PaymentStatus::REJECTED) {
                PaymentLog::query()->create([
                    'payment_id' => $payment->id,
                    'action' => 'REJECTED',
                    'status' => PaymentStatus::REJECTED->value,
                    'note' => $spec['rejection_reason'],
                    'proof_path' => $proofPath,
                    'acted_by' => $keuanganAdmin?->id,
                    'created_at' => $createdAt->copy()->addMinutes(45),
                    'updated_at' => $createdAt->copy()->addMinutes(45),
                ]);
            }

            $this->seedStatusHistories($order, $spec, $createdAt, $keuanganAdmin, $pesananAdmin);
        }

        // Tambahkan contoh penyesuaian stok (Stock Opname / ADJUSTMENT)
        $plakat = $products->get('plakat-kayu-jati-ukir-monumen-2-abad');
        if ($plakat) {
            InventoryTransaction::query()->create([
                'product_id' => $plakat->id,
                'type' => InventoryTransactionType::ADJUSTMENT,
                'quantity' => -1,
                'stock_before' => $plakat->stock + 1,
                'stock_after' => $plakat->stock,
                'note' => 'Penyesuaian opname gudang: 1 unit plakat lecet pada sudut ukiran.',
                'created_by' => $produkAdmin?->id,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);
        }
    }

    private function seedStatusHistories(
        Order $order,
        array $spec,
        $createdAt,
        ?User $keuanganAdmin,
        ?User $pesananAdmin
    ): void {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => OrderStatus::PENDING_PAYMENT,
            'description' => $order->is_preorder
                ? 'Pesanan Pre-Order berhasil dibuat. Menunggu pembayaran dari pembeli.'
                : 'Pesanan berhasil dibuat. Menunggu pembayaran dari pembeli.',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        if (! empty($spec['has_proof'])) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::WAITING_VERIFICATION,
                'description' => 'Bukti pembayaran diunggah. Menunggu verifikasi panitia.',
                'created_at' => $createdAt->copy()->addMinutes(20),
                'updated_at' => $createdAt->copy()->addMinutes(20),
            ]);
        }

        if ($spec['payment_status'] === PaymentStatus::REJECTED) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::PENDING_PAYMENT,
                'description' => "Bukti pembayaran ditolak: {$spec['rejection_reason']}",
                'changed_by' => $keuanganAdmin?->id,
                'created_at' => $createdAt->copy()->addMinutes(45),
                'updated_at' => $createdAt->copy()->addMinutes(45),
            ]);
            return;
        }

        if ($spec['order_status'] === OrderStatus::CANCELLED) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::CANCELLED,
                'description' => 'Pesanan dibatalkan atas permintaan pembeli.',
                'changed_by' => $pesananAdmin?->id,
                'created_at' => $createdAt->copy()->addHours(2),
                'updated_at' => $createdAt->copy()->addHours(2),
            ]);
            return;
        }

        if ($spec['order_status'] === OrderStatus::EXPIRED) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::EXPIRED,
                'description' => 'Batas waktu pembayaran telah berakhir. Stok reservasi dilepas otomatis.',
                'created_at' => $createdAt->copy()->addHours(24),
                'updated_at' => $createdAt->copy()->addHours(24),
            ]);
            return;
        }

        if (in_array($spec['order_status'], [
            OrderStatus::PROCESSING,
            OrderStatus::READY_FOR_PICKUP,
            OrderStatus::SHIPPED,
            OrderStatus::COMPLETED,
        ], true)) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::PROCESSING,
                'description' => 'Pembayaran telah diverifikasi. Pesanan sedang disiapkan.',
                'changed_by' => $keuanganAdmin?->id,
                'created_at' => $createdAt->copy()->addMinutes(45),
                'updated_at' => $createdAt->copy()->addMinutes(45),
            ]);
        }

        if ($spec['order_status'] === OrderStatus::READY_FOR_PICKUP) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::READY_FOR_PICKUP,
                'description' => 'Pesanan sudah dikemas dan siap diambil di Stand Resmi PP. Panyeppen.',
                'changed_by' => $pesananAdmin?->id,
                'created_at' => $createdAt->copy()->addHours(3),
                'updated_at' => $createdAt->copy()->addHours(3),
            ]);
        }

        if (in_array($spec['order_status'], [OrderStatus::SHIPPED, OrderStatus::COMPLETED], true)) {
            if ($order->fulfillment_method === FulfillmentMethod::SHIPPING) {
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => OrderStatus::SHIPPED,
                    'description' => "Paket diserahkan ke {$order->shipping_courier} (Resi: {$order->tracking_number}).",
                    'changed_by' => $pesananAdmin?->id,
                    'created_at' => $createdAt->copy()->addHours(5),
                    'updated_at' => $createdAt->copy()->addHours(5),
                ]);
            } else {
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'status' => OrderStatus::READY_FOR_PICKUP,
                    'description' => 'Pesanan siap diambil di stand panitia.',
                    'changed_by' => $pesananAdmin?->id,
                    'created_at' => $createdAt->copy()->addHours(3),
                    'updated_at' => $createdAt->copy()->addHours(3),
                ]);
            }
        }

        if ($spec['order_status'] === OrderStatus::COMPLETED) {
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'status' => OrderStatus::COMPLETED,
                'description' => $order->fulfillment_method === FulfillmentMethod::SHIPPING
                    ? 'Paket telah diterima oleh pembeli.'
                    : 'Pesanan telah diambil di stand resmi PP. Panyeppen.',
                'changed_by' => $pesananAdmin?->id,
                'created_at' => $createdAt->copy()->addDay(),
                'updated_at' => $createdAt->copy()->addDay(),
            ]);
        }
    }
}
