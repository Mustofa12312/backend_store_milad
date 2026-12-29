<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Panyeppen Heritage Store</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #252925; }
        h1 { color: #123B2A; margin-bottom: 4px; font-size: 18px; }
        .sub { color: #6B7280; margin-bottom: 16px; }
        .summary { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .summary td { background: #F8F6EF; border: 1px solid #C5A15B; padding: 10px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #123B2A; color: #FFF; padding: 7px; text-align: left; font-size: 10px; }
        table.data td { border-bottom: 1px solid #E5E7EB; padding: 6px 7px; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Penjualan — Panyeppen Heritage Store</h1>
    <div class="sub">Periode: {{ strtoupper($period) }} @if($from || $to) ({{ $from ?? '...' }} s/d {{ $to ?? '...' }}) @endif</div>

    <table class="summary">
        <tr>
            <td><strong>Total Omzet Terverifikasi:</strong><br>Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
            <td><strong>Transaksi Lunas:</strong><br>{{ $paidCount }} pesanan</td>
            <td><strong>Menunggu Pembayaran:</strong><br>{{ $unpaidCount }} pesanan</td>
            <td><strong>Total Pesanan Tercatat:</strong><br>{{ $orders->count() }} pesanan</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No. Pesanan</th>
                <th>Tanggal (WIB)</th>
                <th>Pembeli</th>
                <th>Pengambilan</th>
                <th class="right">Grand Total</th>
                <th>Status Bayar</th>
                <th>Status Pesanan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orders as $order)
                <tr>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->created_at?->timezone($tz)->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->customer_name }} ({{ $order->customer_phone }})</td>
                    <td>{{ $order->fulfillment_method?->label() }}</td>
                    <td class="right">Rp {{ number_format((float)$order->grand_total, 0, ',', '.') }}</td>
                    <td>{{ $order->payment_status?->label() }}</td>
                    <td>{{ $order->order_status?->label() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
