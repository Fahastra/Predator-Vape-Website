<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1 { margin: 0; font-size: 16px; }
        .meta { color: #475569; margin: 4px 0 14px; font-size: 10px; }
        .kpi { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi td { border: 1px solid #cbd5e1; padding: 8px 10px; background: #f8fafc; }
        .kpi .label { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .kpi .val { font-size: 13px; font-weight: bold; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #0f172a; color: #ffffff; padding: 6px 8px; text-align: left; font-size: 9px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; }
        .right { text-align: right; }
        .footer { margin-top: 16px; font-size: 9px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $storeName }} — Laporan Penjualan (Stock-Out FEFO)</h1>
    <p class="meta">
        Periode: <strong>{{ $report['period']['date_from'] }}</strong> s.d. <strong>{{ $report['period']['date_to'] }}</strong>
        · Dicetak oleh: {{ $generatedBy }} ({{ now('Asia/Jakarta')->format('d M Y H:i') }} WIB)
    </p>

    <table class="kpi">
        <tr>
            <td>
                <div class="label">Transaksi Selesai</div>
                <div class="val">{{ $report['summary']['completed_count'] }} Inv</div>
            </td>
            <td>
                <div class="label">Total Unit Terjual</div>
                <div class="val">{{ number_format($report['summary']['total_qty'], 0, ',', '.') }} pcs</div>
            </td>
            <td>
                <div class="label">Total Pendapatan (Omzet)</div>
                <div class="val">Rp {{ number_format($report['summary']['total_amount'], 0, ',', '.') }}</div>
            </td>
            @if ($includeProfit)
                <td>
                    <div class="label">Total HPP Aktual</div>
                    <div class="val">Rp {{ number_format($report['summary']['total_cogs'] ?? 0, 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="label">Total Laba Kotor</div>
                    <div class="val">Rp {{ number_format($report['summary']['gross_profit'] ?? 0, 0, ',', '.') }}</div>
                </td>
            @endif
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>Waktu (WIB)</th>
                <th>Pelanggan</th>
                <th>Kasir</th>
                <th class="right">Qty</th>
                <th class="right">Total Penjualan</th>
                @if ($includeProfit)
                    <th class="right">HPP Aktual</th>
                    <th class="right">Laba Kotor</th>
                @endif
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row['invoice_number'] }}</td>
                    <td>{{ $row['sale_date'] }}</td>
                    <td>{{ $row['customer_name'] }}</td>
                    <td>{{ $row['user_name'] }}</td>
                    <td class="right">{{ $row['total_qty'] }} pcs</td>
                    <td class="right">Rp {{ number_format($row['total_amount'], 0, ',', '.') }}</td>
                    @if ($includeProfit)
                        <td class="right">Rp {{ number_format($row['total_cogs'] ?? 0, 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format($row['gross_profit'] ?? 0, 0, ',', '.') }}</td>
                    @endif
                    <td>{{ $row['status_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $includeProfit ? 9 : 7 }}" style="text-align: center; color: #64748b; padding: 14px;">
                        Tidak ada transaksi penjualan pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dokumen resmi dihasilkan oleh {{ $storeName }}</div>
</body>
</html>
