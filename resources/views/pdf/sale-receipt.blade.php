<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $sale->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
            padding: 16px;
        }
        .header {
            text-align: center;
            border-bottom: 1.5px dashed #94a3b8;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .subtitle {
            font-size: 10px;
            color: #475569;
            margin: 3px 0 0;
        }
        .void-banner {
            background: #ffe4e6;
            color: #be123c;
            border: 1px solid #fda4af;
            text-align: center;
            padding: 6px;
            font-weight: bold;
            margin-bottom: 12px;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .meta-table td {
            padding: 2px 0;
        }
        .meta-right {
            text-align: right;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .items-table th {
            text-align: left;
            font-size: 9.5px;
            text-transform: uppercase;
            color: #475569;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            padding: 6px 4px;
        }
        .items-table td {
            padding: 6px 4px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .variant {
            font-size: 9px;
            color: #64748b;
        }
        .summary-table {
            width: 100%;
            margin-top: 4px;
            font-size: 11px;
        }
        .summary-table td {
            padding: 3px 4px;
        }
        .total-row td {
            font-size: 13px;
            font-weight: bold;
            border-top: 1.5px solid #0f172a;
            padding-top: 6px;
        }
        .badge-paid {
            display: inline-block;
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: bold;
        }
        .footer {
            margin-top: 18px;
            border-top: 1.5px dashed #94a3b8;
            padding-top: 10px;
            text-align: center;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">{{ $storeName }}</p>
        <p class="subtitle">Struk Pembayaran Penjualan Tunai (FEFO Verified)</p>
    </div>

    @if ($sale->status->value === 'voided')
        <div class="void-banner">
            TRANSAKSI DIBATALKAN (VOID) — {{ $sale->voided_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
        </div>
    @endif

    <table class="meta-table">
        <tr>
            <td><strong>No. Invoice:</strong> {{ $sale->invoice_number }}</td>
            <td class="meta-right"><strong>Tanggal:</strong> {{ $sale->sale_date?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
        </tr>
        <tr>
            <td><strong>Pelanggan:</strong> {{ $sale->customer?->name ?? 'Pelanggan Walk-In' }}</td>
            <td class="meta-right"><strong>Kasir:</strong> {{ $sale->user?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Metode:</strong> Tunai (Cash)</td>
            <td class="meta-right"><span class="badge-paid">PAID (LUNAS)</span></td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product?->name }}</strong>
                        @if ($item->product?->variant)
                            <div class="variant">{{ $item->product->variant }}</div>
                        @endif
                    </td>
                    <td class="text-right">{{ $item->qty }}</td>
                    <td class="text-right">Rp {{ number_format((float) $item->unit_sell_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr class="total-row">
            <td>TOTAL BAYAR</td>
            <td class="text-right">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Uang Tunai Diterima</td>
            <td class="text-right">Rp {{ number_format((float) $sale->cash_received, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Kembalian</td>
            <td class="text-right">Rp {{ number_format((float) $sale->change_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="footer">
        <p style="margin: 0 0 3px;">Terima kasih telah berbelanja di {{ $storeName }}.</p>
        <p style="margin: 0;">Barang yang sudah dibeli dipastikan dalam kondisi layak jual &amp; lolos kontrol FEFO.</p>
    </div>
</body>
</html>
