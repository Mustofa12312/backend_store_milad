<?php

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Reserve stock for checkout items inside an active DB transaction.
     *
     * @param  array<int, array{product: Product, variant: ?ProductVariant, quantity: int, is_preorder?: bool}>  $resolvedItems
     */
    public function reserveForOrder(Order $order, array $resolvedItems): void
    {
        foreach ($resolvedItems as $item) {
            /** @var Product $product */
            $product = $item['product'];
            /** @var ?ProductVariant $variant */
            $variant = $item['variant'];
            $qty = (int) $item['quantity'];

            if (! empty($item['is_preorder'])) {
                $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

                if (! $lockedProduct->is_preorder) {
                    throw ValidationException::withMessages([
                        'items' => ["Produk {$lockedProduct->name} tidak tersedia untuk Pre-Order."],
                    ]);
                }

                if ($lockedProduct->preorder_quota !== null) {
                    $remaining = max(0, (int) $lockedProduct->preorder_quota - (int) $lockedProduct->preorder_count);
                    if ($remaining < $qty) {
                        throw ValidationException::withMessages([
                            'items' => ["Kuota Pre-Order untuk {$lockedProduct->name} tidak mencukupi. Tersisa {$remaining}."],
                        ]);
                    }
                }

                $lockedProduct->increment('preorder_count', $qty);

                continue;
            }

            if ($variant) {
                $available = $variant->stock - $variant->reserved_stock;
                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok varian {$product->name} ({$variant->variant_value}) tidak mencukupi. Tersisa {$available}."],
                    ]);
                }

                $before = $variant->available_stock;
                $variant->increment('reserved_stock', $qty);
                $product->increment('reserved_stock', $qty);

                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'order_id' => $order->id,
                    'type' => InventoryTransactionType::RESERVE,
                    'quantity' => -$qty,
                    'stock_before' => $before,
                    'stock_after' => max(0, $before - $qty),
                    'note' => "Reservasi pesanan {$order->order_number} ({$variant->variant_value})",
                ]);
            } else {
                $available = $product->stock - $product->reserved_stock;
                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok produk {$product->name} tidak mencukupi. Tersisa {$available}."],
                    ]);
                }

                $before = $product->available_stock;
                $product->increment('reserved_stock', $qty);

                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'type' => InventoryTransactionType::RESERVE,
                    'quantity' => -$qty,
                    'stock_before' => $before,
                    'stock_after' => max(0, $before - $qty),
                    'note' => "Reservasi pesanan {$order->order_number}",
                ]);
            }
        }
    }

    /**
     * Permanently deduct reserved stock once payment is verified.
     */
    public function deductReservedForOrder(Order $order, ?User $actor = null): void
    {
        if ($order->stock_deducted) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
            if (! $product) {
                continue;
            }

            $qty = (int) $item->quantity;

            if ($item->is_preorder) {
                $product->sold_count += $qty;
                $product->save();

                continue;
            }

            if ($item->product_variant_id) {
                $variant = ProductVariant::query()->whereKey($item->product_variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $before = (int) $variant->stock;
                    $variant->stock = max(0, $variant->stock - $qty);
                    $variant->reserved_stock = max(0, $variant->reserved_stock - $qty);
                    $variant->save();

                    $product->stock = max(0, $product->stock - $qty);
                    $product->reserved_stock = max(0, $product->reserved_stock - $qty);
                    $product->sold_count += $qty;
                    $product->save();

                    InventoryTransaction::query()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $variant->id,
                        'order_id' => $order->id,
                        'type' => InventoryTransactionType::OUT,
                        'quantity' => -$qty,
                        'stock_before' => $before,
                        'stock_after' => $variant->stock,
                        'note' => "Pengurangan stok final pembayaran disetujui ({$order->order_number})",
                        'created_by' => $actor?->id,
                    ]);

                    continue;
                }
            }

            $before = (int) $product->stock;
            $product->stock = max(0, $product->stock - $qty);
            $product->reserved_stock = max(0, $product->reserved_stock - $qty);
            $product->sold_count += $qty;
            $product->save();

            InventoryTransaction::query()->create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'type' => InventoryTransactionType::OUT,
                'quantity' => -$qty,
                'stock_before' => $before,
                'stock_after' => $product->stock,
                'note' => "Pengurangan stok final pembayaran disetujui ({$order->order_number})",
                'created_by' => $actor?->id,
            ]);
        }

        $order->forceFill([
            'stock_deducted' => true,
        ])->save();
    }

    /**
     * Release reserved stock (or restore deducted stock) when an order expires or is cancelled.
     */
    public function releaseForOrder(Order $order, ?User $actor = null, string $reason = 'Pesanan dibatalkan/kedaluwarsa'): void
    {
        if ($order->stock_released) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
            if (! $product) {
                continue;
            }

            $qty = (int) $item->quantity;

            if ($item->is_preorder) {
                $product->preorder_count = max(0, (int) $product->preorder_count - $qty);
                if ($order->stock_deducted) {
                    $product->sold_count = max(0, (int) $product->sold_count - $qty);
                }
                $product->save();

                continue;
            }

            if ($order->stock_deducted) {
                if ($item->product_variant_id) {
                    $variant = ProductVariant::query()->whereKey($item->product_variant_id)->lockForUpdate()->first();
                    if ($variant) {
                        $before = (int) $variant->stock;
                        $variant->stock += $qty;
                        $variant->save();

                        $product->stock += $qty;
                        $product->sold_count = max(0, $product->sold_count - $qty);
                        $product->save();

                        InventoryTransaction::query()->create([
                            'product_id' => $product->id,
                            'product_variant_id' => $variant->id,
                            'order_id' => $order->id,
                            'type' => InventoryTransactionType::IN,
                            'quantity' => $qty,
                            'stock_before' => $before,
                            'stock_after' => $variant->stock,
                            'note' => "{$reason} ({$order->order_number})",
                            'created_by' => $actor?->id,
                        ]);

                        continue;
                    }
                }

                $before = (int) $product->stock;
                $product->stock += $qty;
                $product->sold_count = max(0, $product->sold_count - $qty);
                $product->save();

                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'type' => InventoryTransactionType::IN,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $product->stock,
                    'note' => "{$reason} ({$order->order_number})",
                    'created_by' => $actor?->id,
                ]);
            } else {
                if ($item->product_variant_id) {
                    $variant = ProductVariant::query()->whereKey($item->product_variant_id)->lockForUpdate()->first();
                    if ($variant) {
                        $before = $variant->available_stock;
                        $variant->reserved_stock = max(0, $variant->reserved_stock - $qty);
                        $variant->save();

                        $product->reserved_stock = max(0, $product->reserved_stock - $qty);
                        $product->save();

                        InventoryTransaction::query()->create([
                            'product_id' => $product->id,
                            'product_variant_id' => $variant->id,
                            'order_id' => $order->id,
                            'type' => InventoryTransactionType::RELEASE,
                            'quantity' => $qty,
                            'stock_before' => $before,
                            'stock_after' => $variant->available_stock,
                            'note' => "{$reason} ({$order->order_number})",
                            'created_by' => $actor?->id,
                        ]);

                        continue;
                    }
                }

                $before = $product->available_stock;
                $product->reserved_stock = max(0, $product->reserved_stock - $qty);
                $product->save();

                InventoryTransaction::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'type' => InventoryTransactionType::RELEASE,
                    'quantity' => $qty,
                    'stock_before' => $before,
                    'stock_after' => $product->available_stock,
                    'note' => "{$reason} ({$order->order_number})",
                    'created_by' => $actor?->id,
                ]);
            }
        }

        $order->forceFill([
            'stock_released' => true,
        ])->save();
    }

    /** Product stock is the sum of its variants whenever variants exist. */
    public function syncProductStockFromVariants(Product $product): void
    {
        DB::transaction(function () use ($product) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->variants()->exists()) {
                $locked->stock = (int) $locked->variants()->sum('stock');
                $locked->reserved_stock = (int) $locked->variants()->sum('reserved_stock');
                $locked->save();
            }
        });
    }

    public function logInitialStock(Product $product, ?ProductVariant $variant, string $note, ?User $actor = null): void
    {
        $stock = (int) ($variant ?? $product)->stock;
        if ($stock <= 0) {
            return;
        }

        InventoryTransaction::query()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'type' => InventoryTransactionType::IN,
            'quantity' => $stock,
            'stock_before' => 0,
            'stock_after' => $stock,
            'note' => $note,
            'created_by' => $actor?->id,
        ]);
    }

    /**
     * Manual inventory adjustment by admin.
     */
    public function adjustStock(
        Product $product,
        ?ProductVariant $variant,
        InventoryTransactionType $type,
        int $quantity,
        string $note,
        ?User $actor = null
    ): InventoryTransaction {
        return DB::transaction(function () use ($product, $variant, $type, $quantity, $note, $actor) {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $lockedVariant = $variant
                ? ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->firstOrFail()
                : null;

            if (! $lockedVariant && $lockedProduct->variants()->exists()) {
                throw ValidationException::withMessages([
                    'product_variant_id' => ['Produk ini memiliki varian. Pilih varian yang stoknya ingin disesuaikan.'],
                ]);
            }

            $target = $lockedVariant ?? $lockedProduct;
            $before = (int) $target->stock;

            $delta = match ($type) {
                InventoryTransactionType::IN => abs($quantity),
                InventoryTransactionType::OUT => -abs($quantity),
                InventoryTransactionType::ADJUSTMENT => $quantity - $before,
                default => throw ValidationException::withMessages([
                    'type' => ['Tipe transaksi stok tidak valid untuk penyesuaian manual.'],
                ]),
            };

            $after = $before + $delta;
            if ($after < $target->reserved_stock) {
                throw ValidationException::withMessages([
                    'quantity' => ["Stok akhir ({$after}) tidak boleh lebih kecil dari stok tereservasi ({$target->reserved_stock})."],
                ]);
            }

            if ($lockedVariant) {
                $lockedVariant->stock = $after;
                $lockedVariant->save();

                $lockedProduct->stock = max(0, $lockedProduct->stock + $delta);
                $lockedProduct->save();
            } else {
                $lockedProduct->stock = $after;
                $lockedProduct->save();
            }

            return InventoryTransaction::query()->create([
                'product_id' => $lockedProduct->id,
                'product_variant_id' => $lockedVariant?->id,
                'type' => $type,
                'quantity' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => $note,
                'created_by' => $actor?->id,
            ]);
        });
    }
}
