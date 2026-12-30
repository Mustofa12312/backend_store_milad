<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #252925; font-size: 12px; margin: 0; padding: 24px; }
        .header { border-bottom: 3px solid #123B2A; padding-bottom: 14px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: bold; color: #123B2A; }
        .tagline { font-size: 11px; color: #C5A15B; letter-spacing: 1px; text-transform: uppercase; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta-table td { vertical-align: top; padding: 4px 0; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; background: #F8F6EF; border: 1px solid #C5A15B; color: #123B2A; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th { background: #123B2A; color: #FFFFFF; text-align: left; padding: 8px 10px; font-size: 11px; }
        .items-table td { border-bottom: 1px solid #E5E7EB; padding: 8px 10px; }
        .text-right { text-align: right; }
        .totals { width: 45%; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .totals .grand td { border-top: 2px solid #123B2A; font-weight: bold; font-size: 14px; color: #123B2A; padding-top: 8px; }
        .footer { margin-top: 32px; border-top: 1px solid #D1D5DB; padding-top: 12px; font-size: 10px; color: #6B7280; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td style="width: 58px; vertical-align: middle;">
                    @if(extension_loaded('gd') && file_exists(public_path('icon_logo_pdf.png')))
                        <img src="{{ public_path('icon_logo_pdf.png') }}" alt="Logo" style="width: 48px; height: 48px;">
                    @endif
                </td>
                <td>
                    <div class="brand">{{ $storeName }}</div>
                    <div class="tagline">Official Souvenir E-Commerce — Milad 2 Abad Panyeppen</div>
                    <div style="margin-top: 6px; font-size: 10px; color: #4B5563;">{{ $storeAddress }} | WA: +{{ $storeWhatsapp }}</div>
                </td>
                <td class="text-right">
                    <div style="font-size: 18px; font-weight: bold; color: #123B2A;">INVOICE RESMI</div>
                    @if($order->is_preorder)
                        <div style="margin-top: 3px;"><span class="badge">PRE-ORDER</span></div>
                    @endif
                    <div style="font-size: 13px; font-weight: bold; margin-top: 4px;">{{ $order->order_number }}</div>
                    <div style="font-size: 10px; color: #6B7280; margin-top: 2px;">{{ $order->created_at?->timezone($tz)->format('d M Y, H:i') }} WIB</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 55%;">
                <strong style="color: #123B2A;">Kepada Yth:</strong><br>
                {{ $order->customer_name }}<br>
                WhatsApp: {{ $order->customer_phone }}<br>
                @if($order->customer_email)
                    Email: {{ $order->customer_email }}<br>
                @endif
                @if($order->shipping_address)
                    Alamat: {{ $order->shipping_address }}
                @endif
            </td>
            <td class="text-right">
                <strong style="color: #123B2A;">Status Pembayaran:</strong><br>
                <span class="badge">{{ $order->payment_status?->label() }}</span><br><br>
                <strong style="color: #123B2A;">Metode Pengambilan:</strong><br>
                {{ $order->fulfillment_method?->label() }}<br>
                <strong>Metode Bayar:</strong> {{ $order->payment?->payment_method?->label() ?? 'Transfer Bank' }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>SKU</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->is_preorder)
                            <span class="badge" style="padding: 1px 6px; font-size: 9px; margin-left: 4px;">PRE-ORDER</span>
                        @endif
                        @if($item->variant_snapshot)
                            <div style="font-size: 10px; color: #6B7280;">
                                @foreach($item->variant_snapshot as $k => $v)
                                    {{ $k }}: {{ $v }}
                                @endforeach
                            </div>
                        @endif
                        @if($item->is_preorder && $item->preorder_estimate)
                            <div style="font-size: 10px; color: #92400E;">Estimasi siap: {{ $item->preorder_estimate }}</div>
                        @endif
                    </td>
                    <td>{{ $item->sku }}</td>
                    <td class="text-right">Rp {{ number_format((float)$item->price, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="text-right">Rp {{ number_format((float)$order->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if((float)$order->discount_total > 0)
        <tr>
            <td>Diskon {{ $order->coupon_code ? "({$order->coupon_code})" : '' }}</td>
            <td class="text-right">- Rp {{ number_format((float)$order->discount_total, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr>
            <td>Biaya Pengiriman</td>
            <td class="text-right">Rp {{ number_format((float)$order->shipping_cost, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td>Total Tagihan</td>
            <td class="text-right">Rp {{ number_format((float)$order->grand_total, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if($order->notes)
        <div style="margin-top: 16px; padding: 10px; background: #F8F6EF; border-left: 3px solid #C5A15B;">
            <strong>Catatan Pembeli:</strong> {{ $order->notes }}
        </div>
    @endif

    <div class="footer">
        Terima kasih telah berpartisipasi dalam Milad 2 Abad Pondok Pesantren Panyeppen (1826–2026).<br>
        Invoice ini diterbitkan secara otomatis oleh sistem Panyeppen Heritage Store.
    </div>
</body>
</html>
