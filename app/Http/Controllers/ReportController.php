<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Supplier;
use App\Services\ExcelExportService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ExcelExportService $excelExportService,
    ) {}

    public function purchases(Request $request): Response
    {
        abort_unless($request->user()->can('reports.operational.view'), 403);

        $supplierId = $request->integer('supplier_id') ?: null;
        $status = (string) $request->string('status', 'completed');

        $report = $this->reportService->purchaseReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
            supplierId: $supplierId,
            status: $status,
        );

        return Inertia::render('Reports/Purchases', [
            'report' => $report,
            'suppliers' => Supplier::query()
                ->select(['id', 'code', 'name'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'date_from' => $report['period']['date_from'],
                'date_to' => $report['period']['date_to'],
                'supplier_id' => $supplierId,
                'status' => $status,
            ],
        ]);
    }

    public function purchasesPdf(Request $request): HttpResponse
    {
        abort_unless($request->user()->can('reports.operational.view'), 403);

        $report = $this->reportService->purchaseReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
            supplierId: $request->integer('supplier_id') ?: null,
            status: (string) $request->string('status', 'completed'),
        );

        $pdf = Pdf::loadView('pdf.report-purchases', [
            'report' => $report,
            'storeName' => config('app.name', 'Predator Vape Store'),
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("laporan-pembelian-{$report['period']['date_from']}-sd-{$report['period']['date_to']}.pdf");
    }

    public function purchasesExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->can('reports.operational.view'), 403);

        $report = $this->reportService->purchaseReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
            supplierId: $request->integer('supplier_id') ?: null,
            status: (string) $request->string('status', 'completed'),
        );

        return $this->excelExportService->exportPurchases($report);
    }

    public function sales(Request $request): Response
    {
        abort_unless($request->user()->can('reports.operational.view'), 403);

        $includeProfit = $request->user()->can('reports.profit_loss.view');
        $customerId = $request->integer('customer_id') ?: null;
        $status = (string) $request->string('status', 'completed');

        $report = $this->reportService->saleReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
            customerId: $customerId,
            status: $status,
            includeProfit: $includeProfit,
        );

        return Inertia::render('Reports/Sales', [
            'report' => $report,
            'canViewProfit' => $includeProfit,
            'customers' => Customer::query()
                ->select(['id', 'code', 'name'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'date_from' => $report['period']['date_from'],
                'date_to' => $report['period']['date_to'],
                'customer_id' => $customerId,
                'status' => $status,
            ],
        ]);
    }

    public function salesPdf(Request $request): HttpResponse
    {
        abort_unless($request->user()->can('reports.operational.view'), 403);

        $includeProfit = $request->user()->can('reports.profit_loss.view');
        $report = $this->reportService->saleReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
            customerId: $request->integer('customer_id') ?: null,
            status: (string) $request->string('status', 'completed'),
            includeProfit: $includeProfit,
        );

        $pdf = Pdf::loadView('pdf.report-sales', [
            'report' => $report,
            'includeProfit' => $includeProfit,
            'storeName' => config('app.name', 'Predator Vape Store'),
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("laporan-penjualan-{$report['period']['date_from']}-sd-{$report['period']['date_to']}.pdf");
    }

    public function salesExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->can('reports.operational.view'), 403);

        $includeProfit = $request->user()->can('reports.profit_loss.view');
        $report = $this->reportService->saleReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
            customerId: $request->integer('customer_id') ?: null,
            status: (string) $request->string('status', 'completed'),
            includeProfit: $includeProfit,
        );

        return $this->excelExportService->exportSales($report, $includeProfit);
    }

    public function profitLoss(Request $request): Response
    {
        abort_unless($request->user()->can('reports.profit_loss.view'), 403);

        $report = $this->reportService->profitLossReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
        );

        return Inertia::render('Reports/ProfitLoss', [
            'report' => $report,
            'filters' => [
                'date_from' => $report['period']['date_from'],
                'date_to' => $report['period']['date_to'],
            ],
        ]);
    }

    public function profitLossPdf(Request $request): HttpResponse
    {
        abort_unless($request->user()->can('reports.profit_loss.view'), 403);

        $report = $this->reportService->profitLossReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
        );

        $pdf = Pdf::loadView('pdf.report-profit-loss', [
            'report' => $report,
            'storeName' => config('app.name', 'Predator Vape Store'),
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("laporan-laba-rugi-{$report['period']['date_from']}-sd-{$report['period']['date_to']}.pdf");
    }

    public function profitLossExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->can('reports.profit_loss.view'), 403);

        $report = $this->reportService->profitLossReport(
            dateFrom: $request->input('date_from'),
            dateTo: $request->input('date_to'),
        );

        return $this->excelExportService->exportProfitLoss($report);
    }
}
