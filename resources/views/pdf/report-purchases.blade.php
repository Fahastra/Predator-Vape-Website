<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pembelian</title>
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
    <h1>{{ $storeName }} — Laporan Pembelian (Stock-In)</h1>
    <p class="meta">
        Periode: <strong>{{ $report['period']['date_from'] }}</strong> s.d. <strong>{{ $report['period']['date_to'] }}</strong>
        · Dicetak oleh: {{ $generatedBy }} ({{ now('Asia/Jakarta')->format('d M Y H:i') }} WIB)
    </p>

    <table class="kpi">
        <tr>
            <td>
                <div class="label">Transaksi Selesai</div>
                <div class="val">{{ $report['summary']['completed_count'] }} PO</div>
            </td>
            <td>
                <div class="label">Total Unit Masuk</div>
                <div class="val">{{ number_format($report['summary']['total_qty'], 0, ',', '.') }} pcs</div>
            </td>
            <td>
                <div class="label">Total Nilai Pembelian (Tunai Paid)</div>
                <div class="val">Rp {{ number_format($report['summary']['total_amount'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No. PO</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>Petugas</th>
                <th class="right">Item / Qty</th>
                <th class="right">Total Belanja</th>
                <th>Pembayaran</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row['invoice_number'] }}</td>
                    <td>{{ $row['purchase_date'] }}</td>
                    <td>{{ $row['supplier_name'] }}</td>
                    <td>{{ $row['user_name'] }}</td>
                    <td class="right">{{ $row['items_count'] }} baris / {{ $row['total_qty'] }} pcs</td>
                    <td class="right">Rp {{ number_format($row['total_amount'], 0, ',', '.') }}</td>
                    <td>{{ $row['payment_status'] }}</td>
                    <td>{{ $row['status_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: #64748b; padding: 14px;">Tidak ada transaksi pembelian pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dokumen resmi dihasilkan oleh {{ $storeName }}</div>
</body>
</html>
