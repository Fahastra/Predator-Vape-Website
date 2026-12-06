<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredCustomerController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Cron\CheckExpiringBatchesController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inventory\BatchController;
use App\Http\Controllers\Inventory\ExpiryMonitorController;
use App\Http\Controllers\Inventory\InitialStockController;
use App\Http\Controllers\Inventory\PurchaseController;
use App\Http\Controllers\Inventory\SaleController;
use App\Http\Controllers\Inventory\StockAdjustmentController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\Master\BrandController;
use App\Http\Controllers\Master\CategoryController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Endpoint Cron Vercel (dipanggil otomatis pukul 08:00 WIB / 01:00 UTC dengan header Authorization: Bearer <CRON_SECRET>)
Route::get('/cron/check-expiring-batches', CheckExpiringBatchesController::class)
    ->name('cron.check-expiring-batches');

// Portal Katalog Pelanggan (Publik tanpa login + opsional login Pelanggan)
Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{product}', [CatalogController::class, 'show'])->name('catalog.show');

// Autentikasi Multi-Role
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredCustomerController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredCustomerController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Portal Profil Pelanggan (Khusus Pelanggan login)
Route::middleware(['auth', 'role:customer'])->prefix('pelanggan')->name('customer.')->group(function (): void {
    Route::get('/profil', [CustomerPortalController::class, 'profile'])->name('profile');
    Route::put('/profil', [CustomerPortalController::class, 'updateProfile'])->name('profile.update');
});

// Area Operasional & Pengawasan (Admin & Manager; Otorisasi tulis dikunci ketat oleh Policies)
Route::middleware(['auth', 'permission:dashboard.view'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('master')->name('master.')->group(function (): void {
        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/merek', [BrandController::class, 'index'])->name('brands.index');
        Route::post('/merek', [BrandController::class, 'store'])->name('brands.store');
        Route::put('/merek/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::delete('/merek/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');

        Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
        Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
        Route::get('/produk/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/pelanggan', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    // Fase 2 & 3: Pembelian (Stock-In), Penjualan FEFO (Stock-Out), Saldo Awal, Batch & Mutasi
    Route::prefix('inventaris')->name('inventory.')->group(function (): void {
        Route::get('/pembelian', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/pembelian/buat', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/pembelian', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/pembelian/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::post('/pembelian/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');

        Route::get('/penjualan', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/penjualan/kasir', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/penjualan/preview-fefo', [SaleController::class, 'previewFefo'])
            ->middleware('throttle:120,1')
            ->name('sales.preview-fefo');
        Route::post('/penjualan', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/penjualan/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('/penjualan/{sale}/struk', [SaleController::class, 'receiptPdf'])->name('sales.receipt');
        Route::post('/penjualan/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

        Route::get('/saldo-awal', [InitialStockController::class, 'index'])->name('initial-stock.index');
        Route::post('/saldo-awal', [InitialStockController::class, 'store'])->name('initial-stock.store');

        // Fase 4: Monitoring Kedaluwarsa (<= 6 Bulan), Notifikasi & Penyesuaian Stok / Write-Off
        Route::get('/kedaluwarsa', [ExpiryMonitorController::class, 'index'])->name('expiry.index');
        Route::post('/kedaluwarsa/pindai', [ExpiryMonitorController::class, 'scan'])->name('expiry.scan');
        Route::post('/notifikasi/{notificationId}/baca', [ExpiryMonitorController::class, 'markNotificationRead'])->name('notifications.read');
        Route::post('/notifikasi/baca-semua', [ExpiryMonitorController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

        Route::get('/penyesuaian', [StockAdjustmentController::class, 'index'])->name('adjustments.index');
        Route::post('/penyesuaian', [StockAdjustmentController::class, 'store'])->name('adjustments.store');
        Route::post('/penyesuaian/write-off', [StockAdjustmentController::class, 'writeOff'])->name('adjustments.write-off');

        Route::get('/batch', [BatchController::class, 'index'])->name('batches.index');
        Route::get('/mutasi', [StockMovementController::class, 'index'])->name('movements.index');
    });

    // Fase 6: Laporan Pembelian, Penjualan, Laba & Rugi (Khusus Manager) & Audit Trail (Khusus Manager)
    Route::prefix('laporan')->name('reports.')->group(function (): void {
        Route::middleware('permission:reports.operational.view')->group(function (): void {
            Route::get('/pembelian', [ReportController::class, 'purchases'])->name('purchases');
            Route::get('/pembelian/pdf', [ReportController::class, 'purchasesPdf'])->name('purchases.pdf');
            Route::get('/pembelian/excel', [ReportController::class, 'purchasesExcel'])->name('purchases.excel');

            Route::get('/penjualan', [ReportController::class, 'sales'])->name('sales');
            Route::get('/penjualan/pdf', [ReportController::class, 'salesPdf'])->name('sales.pdf');
            Route::get('/penjualan/excel', [ReportController::class, 'salesExcel'])->name('sales.excel');
        });

        Route::middleware('permission:reports.profit_loss.view')->group(function (): void {
            Route::get('/laba-rugi', [ReportController::class, 'profitLoss'])->name('profit-loss');
            Route::get('/laba-rugi/pdf', [ReportController::class, 'profitLossPdf'])->name('profit-loss.pdf');
            Route::get('/laba-rugi/excel', [ReportController::class, 'profitLossExcel'])->name('profit-loss.excel');
        });
    });

    Route::middleware('permission:audit_logs.view')->group(function (): void {
        Route::get('/audit-trail', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
