<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Produk</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #252925; }
        h1 { color: #123B2A; margin-bottom: 4px; font-size: 18px; }
        .sub { color: #6B7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #123B2A; color: #FFF; padding: 7px; text-align: left; font-size: 10px; }
        td { border-bottom: 1px solid #E5E7EB; padding: 6px 7px; }
        .right { text-align: right; }
        .low { color: #B91C1C; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Stok Produk — Panyeppen Heritage Store</h1>
    <div class="sub">Dicetak pada: {{ $generatedAt }}</div>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Produk</th>
                <th>Kategori</th>
                <th class="right">Harga</th>
                <th class="right">Fisik</th>
                <th class="right">Reservasi</th>
                <th class="right">Tersedia</th>
                <th class="right">Terjual</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
                <tr>
                    <td>{{ $product->sku }}</td>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->category?->name ?? '-' }}</td>
                    <td class="right">Rp {{ number_format($product->effective_price, 0, ',', '.') }}</td>
                    <td class="right">{{ $product->stock }}</td>
                    <td class="right">{{ $product->reserved_stock }}</td>
                    <td class="right {{ $product->available_stock <= $product->min_stock_threshold ? 'low' : '' }}">{{ $product->available_stock }}</td>
                    <td class="right">{{ $product->sold_count }}</td>
                    <td>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
