<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Laba &amp; Rugi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { margin: 0; font-size: 16px; }
        h2 { margin: 16px 0 8px; font-size: 12px; color: #0f766e; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .meta { color: #475569; margin: 4px 0 14px; font-size: 10px; }
        table.stmt { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.stmt td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; }
        table.stmt tr.bold td { font-weight: bold; background: #f8fafc; }
        table.stmt tr.total td { font-weight: bold; font-size: 12px; background: #0f172a; color: #ffffff; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1e293b; color: #ffffff; padding: 5px 7px; text-align: left; font-size: 9px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 5px 7px; font-size: 9.5px; }
        .right { text-align: right; }
        .loss { color: #be123c; }
        .profit { color: #047857; }
    </style>
</head>
<body>
    @php($s = $report['summary'])
    <h1>{{ $storeName }} — Laporan Laba &amp; Rugi (Actual Batch Costing)</h1>
    <p class="meta">
        Periode: <strong>{{ $report['period']['date_from'] }}</strong> s.d. <strong>{{ $report['period']['date_to'] }}</strong>
        · Khusus Manager · Dicetak oleh: {{ $generatedBy }} ({{ now('Asia/Jakarta')->format('d M Y H:i') }} WIB)
    </p>

    <h2>1. Ikhtisar Laba &amp; Rugi Operasional Inventaris</h2>
    <table class="stmt">
        <tr>
            <td>Total Pendapatan Penjualan (Revenue — {{ $s['transactions_count'] }} transaksi selesai)</td>
            <td class="right">Rp {{ number_format($s['total_revenue'], 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Harga Pokok Penjualan / HPP Aktual per Batch (COGS)</td>
            <td class="right loss">(Rp {{ number_format($s['total_cogs'], 0, ',', '.') }})</td>
        </tr>
        <tr class="bold">
            <td>Laba Kotor (Gross Profit — Margin {{ $s['gross_margin_percent'] }}%)</td>
            <td class="right profit">Rp {{ number_format($s['gross_profit'], 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="padding-left: 18px;">Kerugian Pemusnahan Kedaluwarsa (Expired Write-Off)</td>
            <td class="right loss">(Rp {{ number_format($s['loss_expired_write_off'], 0, ',', '.') }})</td>
        </tr>
        <tr>
            <td style="padding-left: 18px;">Kerugian Barang Rusak / Bocor (Damaged)</td>
            <td class="right loss">(Rp {{ number_format($s['loss_damaged'], 0, ',', '.') }})</td>
        </tr>
        <tr>
            <td style="padding-left: 18px;">Kerugian Selisih Kurang Opname (Opname Deficit)</td>
            <td class="right loss">(Rp {{ number_format($s['loss_opname_deficit'], 0, ',', '.') }})</td>
        </tr>
        <tr class="bold">
            <td>Total Kerugian Stok (Stock Loss)</td>
            <td class="right loss">(Rp {{ number_format($s['total_stock_loss'], 0, ',', '.') }})</td>
        </tr>
        <tr class="total">
            <td>LABA BERSIH OPERASIONAL INVENTARIS (Margin {{ $s['net_margin_percent'] }}%)</td>
            <td class="right">Rp {{ number_format($s['net_operating_profit'], 0, ',', '.') }}</td>
        </tr>
    </table>

    <h2>2. Profitabilitas per Produk</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="right">Qty</th>
                <th class="right">Pendapatan</th>
                <th class="right">HPP Aktual</th>
                <th class="right">Laba Kotor</th>
                <th class="right">Margin</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['product_breakdown'] as $item)
                <tr>
                    <td>{{ $item['product_name'] }} ({{ $item['sku'] }})</td>
                    <td class="right">{{ $item['qty_sold'] }}</td>
                    <td class="right">Rp {{ number_format($item['revenue'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($item['cogs'], 0, ',', '.') }}</td>
                    <td class="right profit">Rp {{ number_format($item['gross_profit'], 0, ',', '.') }}</td>
                    <td class="right">{{ $item['margin_percent'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b;">Belum ada penjualan selesai pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (count($report['loss_events']) > 0)
        <h2>3. Rincian Kerugian Stok (Write-Off / Rusak / Defisit)</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>No. ADJ</th>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Produk &amp; Batch</th>
                    <th class="right">Qty</th>
                    <th class="right">Kerugian Modal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['loss_events'] as $event)
                    <tr>
                        <td>{{ $event['adjustment_number'] }}</td>
                        <td>{{ $event['date'] }}</td>
                        <td>{{ $event['reason_label'] }}</td>
                        <td>{{ $event['product_name'] }} ({{ $event['batch_code'] }})</td>
                        <td class="right">{{ $event['qty_adjusted'] }}</td>
                        <td class="right loss">Rp {{ number_format($event['loss_amount'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
