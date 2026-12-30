<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order {{ $po->po_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #252925; font-size: 11.5px; margin: 0; padding: 24px; }
        .header { border-bottom: 3px solid #123B2A; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 19px; font-weight: bold; color: #123B2A; }
        .sub { font-size: 10px; color: #C5A15B; text-transform: uppercase; letter-spacing: 1px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.meta td { vertical-align: top; padding: 4px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #123B2A; color: #FFFFFF; padding: 8px; text-align: left; font-size: 10.5px; }
        table.items td { border-bottom: 1px solid #E5E7EB; padding: 7px 8px; }
        .right { text-align: right; }
        .totals { width: 48%; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .totals .grand td { border-top: 2px solid #123B2A; font-weight: bold; font-size: 13px; color: #123B2A; }
        .box { background: #F8F6EF; border: 1px solid #C5A15B; padding: 10px; margin-top: 16px; border-radius: 4px; }
        .sign { width: 100%; margin-top: 36px; text-align: center; }
        .sign td { width: 33%; padding-top: 48px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td style="width: 56px; vertical-align: middle;">
                    @if(extension_loaded('gd') && file_exists(public_path('icon_logo_pdf.png')))
                        <img src="{{ public_path('icon_logo_pdf.png') }}" alt="Logo" style="width: 46px; height: 46px;">
                    @endif
                </td>
                <td>
                    <div class="brand">{{ $storeName }}</div>
                    <div class="sub">Dokumen Purchase Order (Pengadaan Barang)</div>
                    <div style="font-size: 10px; color: #4B5563; margin-top: 4px;">{{ $storeAddress }}</div>
                </td>
                <td class="right">
                    <div style="font-size: 17px; font-weight: bold; color: #123B2A;">PURCHASE ORDER</div>
                    <div style="font-size: 13px; font-weight: bold; margin-top: 4px;">{{ $po->po_number }}</div>
                    <div style="font-size: 10px; color: #6B7280;">Tanggal PO: {{ $po->order_date?->format('d M Y') }}</div>
                    @if($po->expected_date)
                        <div style="font-size: 10px; color: #6B7280;">Estimasi Tiba: {{ $po->expected_date?->format('d M Y') }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <strong style="color: #123B2A;">Kepada Supplier / Vendor:</strong><br>
                <strong>{{ $po->supplier?->name }}</strong> ({{ $po->supplier?->code }})<br>
                UP: {{ $po->supplier?->contact_person ?? '-' }} | Telp: {{ $po->supplier?->phone }}<br>
                @if($po->supplier?->address)
                    {{ $po->supplier->address }}<br>
                @endif
                @if($po->supplier?->bank_name)
                    Rekening: {{ $po->supplier->bank_name }} — {{ $po->supplier->bank_account_number }} (a.n. {{ $po->supplier->bank_account_holder }})
                @endif
            </td>
            <td class="right">
                <strong style="color: #123B2A;">Status PO:</strong> {{ $po->status?->label() }}<br>
                <strong style="color: #123B2A;">Skema Pembayaran:</strong> {{ $po->payment_scheme?->label() }}<br>
                <strong style="color: #123B2A;">Status Pembayaran:</strong> {{ $po->payment_status?->label() }}<br>
                @if($po->payment_scheme?->value === 'dp')
                    <strong>Nilai DP ({{ (float)$po->dp_percentage }}%):</strong> Rp {{ number_format((float)$po->dp_amount, 0, ',', '.') }}<br>
                @endif
                <strong>Sudah Dibayar:</strong> Rp {{ number_format((float)$po->paid_amount, 0, ',', '.') }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Produk</th>
                <th>SKU</th>
                <th class="right">Qty Dipesan</th>
                <th class="right">Qty Diterima</th>
                <th class="right">Harga Satuan</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($po->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->variant_label)
                            <div style="font-size: 10px; color: #6B7280;">{{ $item->variant_label }}</div>
                        @endif
                    </td>
                    <td>{{ $item->sku }}</td>
                    <td class="right">{{ $item->quantity_ordered }}</td>
                    <td class="right">{{ $item->quantity_received }}</td>
                    <td class="right">Rp {{ number_format((float)$item->unit_cost, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">Rp {{ number_format((float)$po->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if((float)$po->discount_total > 0)
        <tr>
            <td>Diskon Supplier</td>
            <td class="right">- Rp {{ number_format((float)$po->discount_total, 0, ',', '.') }}</td>
        </tr>
        @endif
        @if((float)$po->tax_total > 0)
        <tr>
            <td>Pajak</td>
            <td class="right">Rp {{ number_format((float)$po->tax_total, 0, ',', '.') }}</td>
        </tr>
        @endif
        @if((float)$po->shipping_cost > 0)
        <tr>
            <td>Ongkos Kirim</td>
            <td class="right">Rp {{ number_format((float)$po->shipping_cost, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr class="grand">
            <td>Total Nilai PO</td>
            <td class="right">Rp {{ number_format((float)$po->grand_total, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Sisa Pelunasan</td>
            <td class="right"><strong>Rp {{ number_format($po->remaining_balance, 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    @if($po->notes)
        <div class="box">
            <strong>Catatan PO:</strong> {{ $po->notes }}
        </div>
    @endif

    <table class="sign">
        <tr>
            <td>Dibuat Oleh<br><br><br><u>{{ $po->creator?->name ?? 'Panitia Pengadaan' }}</u></td>
            <td>Disetujui Oleh<br><br><br><u>{{ $po->approver?->name ?? 'Ketua / Bendahara Panitia' }}</u></td>
            <td>Konfirmasi Supplier<br><br><br><u>{{ $po->supplier?->contact_person ?? $po->supplier?->name }}</u></td>
        </tr>
    </table>
</body>
</html>
