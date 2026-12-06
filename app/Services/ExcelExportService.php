<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportService
{
    /** @param array<string, mixed> $report */
    public function exportPurchases(array $report): BinaryFileResponse
    {
        $from = $report['period']['date_from'];
        $to = $report['period']['date_to'];
        $filename = "laporan-pembelian-{$from}-sd-{$to}.xlsx";

        return $this->streamXlsx($filename, function (Writer $writer) use ($report, $from, $to): void {
            $bold = new Style(fontBold: true);
            $writer->getCurrentSheet()->setName('Laporan Pembelian');

            $storeName = config('app.name', 'Predator Vape Store');
            $writer->addRow(Row::fromValuesWithStyle(["{$storeName} — Laporan Pembelian (Stock-In)"], $bold));
            $writer->addRow(Row::fromValues(["Periode: {$from} s.d. {$to}"]));
            $writer->addRow(Row::fromValues([]));

            $writer->addRow(Row::fromValuesWithStyle([
                'No. PO',
                'Ref Supplier',
                'Tanggal',
                'Supplier',
                'Petugas',
                'Jumlah Item',
                'Total Qty',
                'Total Pembelian (Rp)',
                'Pembayaran',
                'Status',
            ], $bold));

            foreach ($report['rows'] as $row) {
                $writer->addRow(Row::fromValues([
                    $row['invoice_number'],
                    $row['supplier_invoice_ref'] ?? '-',
                    $row['purchase_date'] ?? '-',
                    $row['supplier_name'],
                    $row['user_name'],
                    $row['items_count'],
                    $row['total_qty'],
                    $row['total_amount'],
                    $row['payment_status'],
                    $row['status_label'],
                ]));
            }

            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValuesWithStyle([
                'TOTAL SELESAI',
                '',
                '',
                '',
                '',
                $report['summary']['completed_count'].' transaksi',
                $report['summary']['total_qty'],
                $report['summary']['total_amount'],
                '',
                '',
            ], $bold));
        });
    }

    /** @param array<string, mixed> $report */
    public function exportSales(array $report, bool $includeProfit): BinaryFileResponse
    {
        $from = $report['period']['date_from'];
        $to = $report['period']['date_to'];
        $filename = "laporan-penjualan-{$from}-sd-{$to}.xlsx";

        return $this->streamXlsx($filename, function (Writer $writer) use ($report, $from, $to, $includeProfit): void {
            $bold = new Style(fontBold: true);
            $writer->getCurrentSheet()->setName('Laporan Penjualan');

            $storeName = config('app.name', 'Predator Vape Store');
            $writer->addRow(Row::fromValuesWithStyle(["{$storeName} — Laporan Penjualan (Stock-Out FEFO)"], $bold));
            $writer->addRow(Row::fromValues(["Periode: {$from} s.d. {$to}"]));
            $writer->addRow(Row::fromValues([]));

            $headers = [
                'No. Invoice',
                'Waktu (WIB)',
                'Pelanggan',
                'Kasir',
                'Jumlah Item',
                'Total Qty',
                'Total Penjualan (Rp)',
            ];

            if ($includeProfit) {
                $headers[] = 'HPP Aktual (Rp)';
                $headers[] = 'Laba Kotor (Rp)';
            }

            $headers[] = 'Pembayaran';
            $headers[] = 'Status';

            $writer->addRow(Row::fromValuesWithStyle($headers, $bold));

            foreach ($report['rows'] as $row) {
                $values = [
                    $row['invoice_number'],
                    $row['sale_date'] ?? '-',
                    $row['customer_name'],
                    $row['user_name'],
                    $row['items_count'],
                    $row['total_qty'],
                    $row['total_amount'],
                ];

                if ($includeProfit) {
                    $values[] = $row['total_cogs'] ?? 0;
                    $values[] = $row['gross_profit'] ?? 0;
                }

                $values[] = $row['payment_status'];
                $values[] = $row['status_label'];

                $writer->addRow(Row::fromValues($values));
            }

            $writer->addRow(Row::fromValues([]));
            $totals = [
                'TOTAL SELESAI',
                '',
                '',
                '',
                $report['summary']['completed_count'].' transaksi',
                $report['summary']['total_qty'],
                $report['summary']['total_amount'],
            ];

            if ($includeProfit) {
                $totals[] = $report['summary']['total_cogs'] ?? 0;
                $totals[] = $report['summary']['gross_profit'] ?? 0;
            }

            $totals[] = '';
            $totals[] = '';

            $writer->addRow(Row::fromValuesWithStyle($totals, $bold));
        });
    }

    /** @param array<string, mixed> $report */
    public function exportProfitLoss(array $report): BinaryFileResponse
    {
        $from = $report['period']['date_from'];
        $to = $report['period']['date_to'];
        $filename = "laporan-laba-rugi-{$from}-sd-{$to}.xlsx";

        return $this->streamXlsx($filename, function (Writer $writer) use ($report, $from, $to): void {
            $bold = new Style(fontBold: true);
            $summary = $report['summary'];

            // Sheet 1: Ringkasan Laba & Rugi
            $writer->getCurrentSheet()->setName('Ringkasan Laba Rugi');
            $storeName = config('app.name', 'Predator Vape Store');
            $writer->addRow(Row::fromValuesWithStyle(["{$storeName} — Laporan Laba & Rugi (Actual Batch Costing)"], $bold));
            $writer->addRow(Row::fromValues(["Periode: {$from} s.d. {$to}"]));
            $writer->addRow(Row::fromValues([]));

            $writer->addRow(Row::fromValuesWithStyle(['Komponen Keuangan', 'Nilai (Rp / %)'], $bold));
            $writer->addRow(Row::fromValues(['Jumlah Transaksi Penjualan Selesai', $summary['transactions_count']]));
            $writer->addRow(Row::fromValues(['Total Pendapatan (Revenue)', $summary['total_revenue']]));
            $writer->addRow(Row::fromValues(['Harga Pokok Penjualan / HPP Aktual (COGS)', $summary['total_cogs']]));
            $writer->addRow(Row::fromValuesWithStyle(['Laba Kotor (Gross Profit)', $summary['gross_profit']], $bold));
            $writer->addRow(Row::fromValues(['Margin Laba Kotor (%)', $summary['gross_margin_percent'].'%']));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['Kerugian Pemusnahan Kedaluwarsa (Expired Write-Off)', $summary['loss_expired_write_off']]));
            $writer->addRow(Row::fromValues(['Kerugian Barang Rusak / Bocor (Damaged)', $summary['loss_damaged']]));
            $writer->addRow(Row::fromValues(['Kerugian Selisih Kurang Stock Opname (Deficit)', $summary['loss_opname_deficit']]));
            $writer->addRow(Row::fromValuesWithStyle(['Total Kerugian Stok (Stock Loss)', $summary['total_stock_loss']], $bold));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValuesWithStyle(['LABA BERSIH OPERASIONAL INVENTARIS', $summary['net_operating_profit']], $bold));
            $writer->addRow(Row::fromValues(['Margin Operasional Bersih (%)', $summary['net_margin_percent'].'%']));

            // Sheet 2: Profitabilitas per Produk
            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName('Profitabilitas Produk');
            $writer->addRow(Row::fromValuesWithStyle([
                'SKU',
                'Nama Produk',
                'Varian',
                'Qty Terjual',
                'Pendapatan (Rp)',
                'HPP Aktual (Rp)',
                'Laba Kotor (Rp)',
                'Margin (%)',
            ], $bold));

            foreach ($report['product_breakdown'] as $item) {
                $writer->addRow(Row::fromValues([
                    $item['sku'],
                    $item['product_name'],
                    $item['variant'] ?? '-',
                    $item['qty_sold'],
                    $item['revenue'],
                    $item['cogs'],
                    $item['gross_profit'],
                    $item['margin_percent'].'%',
                ]));
            }

            // Sheet 3: Rincian Kerugian Stok
            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName('Rincian Kerugian Stok');
            $writer->addRow(Row::fromValuesWithStyle([
                'No. Penyesuaian',
                'Tanggal (WIB)',
                'Kategori Kerugian',
                'Produk',
                'Kode Batch',
                'Qty',
                'Nilai Kerugian (Rp)',
                'Petugas',
                'Catatan',
            ], $bold));

            foreach ($report['loss_events'] as $event) {
                $writer->addRow(Row::fromValues([
                    $event['adjustment_number'],
                    $event['date'] ?? '-',
                    $event['reason_label'],
                    $event['product_name'],
                    $event['batch_code'],
                    $event['qty_adjusted'],
                    $event['loss_amount'],
                    $event['user_name'],
                    $event['notes'],
                ]));
            }
        });
    }

    private function streamXlsx(string $filename, callable $populate): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'vv_xlsx_').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($tempPath);
        $populate($writer);
        $writer->close();

        return response()
            ->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}
