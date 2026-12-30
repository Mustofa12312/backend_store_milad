<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Pengiriman {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; margin: 0; padding: 18px; }
        .box { border: 2px solid #123B2A; border-radius: 8px; padding: 16px; }
        .header { border-bottom: 2px dashed #C5A15B; padding-bottom: 10px; margin-bottom: 12px; }
        .title { font-size: 16px; font-weight: bold; color: #123B2A; }
        .order-no { font-size: 18px; font-weight: bold; letter-spacing: 1px; margin-top: 4px; }
        .section { margin-bottom: 12px; }
        .label { font-size: 10px; text-transform: uppercase; color: #6B7280; font-weight: bold; }
        .items { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 11px; }
        .items th, .items td { border: 1px solid #E5E7EB; padding: 5px 7px; text-align: left; }
        .items th { background: #F8F6EF; }
    </style>
</head>
<body>
    <div class="box">
        <div class="header">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 44px; vertical-align: middle;">
                        @if(extension_loaded('gd') && file_exists(public_path('icon_logo_pdf.png')))
                            <img src="{{ public_path('icon_logo_pdf.png') }}" alt="Logo" style="width: 36px; height: 36px;">
                        @endif
                    </td>
                    <td>
                        <div class="title">{{ $storeName }}</div>
                        <div style="font-size: 10px; color: #4B5563;">Milad 2 Abad Pondok Pesantren Panyeppen</div>
                    </td>
                </tr>
            </table>
            <div class="order-no">
                {{ $order->order_number }}
                @if($order->is_preorder)
                    <span style="font-size: 11px; padding: 2px 6px; border: 1px solid #C5A15B; background: #F8F6EF; color: #123B2A; border-radius: 3px; vertical-align: middle;">PRE-ORDER</span>
                @endif
            </div>
        </div>

        <div class="section">
            <div class="label">Penerima</div>
            <div style="font-size: 14px; font-weight: bold; margin-top: 2px;">{{ $order->customer_name }}</div>
            <div>Telp/WA: {{ $order->customer_phone }}</div>
            <div style="margin-top: 4px;">
                {{ $order->shipping_address ?: 'AMBIL DI LOKASI — Stand Resmi PP. Panyeppen' }}
            </div>
            @if($order->shipping_courier || $order->tracking_number)
                <div style="margin-top: 4px; font-weight: bold;">
                    Ekspedisi: {{ $order->shipping_courier ?? '-' }} | Resi: {{ $order->tracking_number ?? '-' }}
                </div>
            @endif
        </div>

        <div class="section">
            <div class="label">Pengirim</div>
            <div>{{ $storeName }} (WA: +{{ $storeWhatsapp }})</div>
            <div style="font-size: 10px; color: #4B5563;">{{ $storeAddress }}</div>
        </div>

        <div class="section">
            <div class="label">Rincian Isi Paket</div>
            <table class="items">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                {{ $item->product_name }}
                                @if($item->variant_snapshot)
                                    ({{ implode(', ', $item->variant_snapshot) }})
                                @endif
                            </td>
                            <td>{{ $item->quantity }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
