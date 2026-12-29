<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Purchase Order — Panyeppen Heritage Store</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #252925; }
        h1 { color: #123B2A; margin-bottom: 4px; font-size: 17px; }
        .sub { color: #6B7280; margin-bottom: 14px; }
        .summary { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .summary td { background: #F8F6EF; border: 1px solid #C5A15B; padding: 9px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #123B2A; color: #FFF; padding: 7px; text-align: left; font-size: 10px; }
        table.data td { border-bottom: 1px solid #E5E7EB; padding: 6px 7px; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Purchase Order (Pengadaan) — Panyeppen Heritage Store</h1>
    <div class="sub">Dicetak pada: {{ $generatedAt }} @if($from || $to) | Periode: {{ $from ?? '...' }} s/d {{ $to ?? '...' }} @endif</div>

    <table class="summary">
        <tr>
            <td><strong>Total PO:</strong><br>{{ $purchaseOrders->count() }} dokumen</td>
            <td><strong>Total Nilai Pengadaan:</strong><br>Rp {{ number_format($totalValue, 0, ',', '.') }}</td>
            <td><strong>Sudah Dibayar (DP/Lunas):</strong><br>Rp {{ number_format($totalPaid, 0, ',', '.') }}</td>
            <td><strong>Sisa Tagihan Supplier:</strong><br>Rp {{ number_format($totalRemaining, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No. PO</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>Skema</th>
                <th class="right">Total PO</th>
                <th class="right">Dibayar</th>
                <th class="right">Sisa</th>
                <th>Status Bayar</th>
                <th>Status PO</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchaseOrders as $po)
                <tr>
                    <td>{{ $po->po_number }}</td>
                    <td>{{ $po->order_date?->format('d/m/Y') }}</td>
                    <td>{{ $po->supplier?->name ?? '-' }}</td>
                    <td>{{ $po->payment_scheme?->value === 'dp' ? 'DP '.$po->dp_percentage.'%' : 'Penuh' }}</td>
                    <td class="right">Rp {{ number_format((float)$po->grand_total, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float)$po->paid_amount, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($po->remaining_balance, 0, ',', '.') }}</td>
                    <td>{{ $po->payment_status?->label() }}</td>
                    <td>{{ $po->status?->label() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
