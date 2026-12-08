<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // 1. Modul Bahan Baku & Pemasok
    Route::prefix('raw-materials')->name('raw-materials.')->group(function () {
        Route::get('/', [RawMaterialController::class, 'index'])->name('index');
        Route::post('/', [RawMaterialController::class, 'store'])->name('store');
        Route::put('/{rawMaterial}', [RawMaterialController::class, 'update'])->name('update');
        Route::delete('/{rawMaterial}', [RawMaterialController::class, 'destroy'])->name('destroy');
        Route::post('/movement', [RawMaterialController::class, 'recordMovement'])->name('movement');
        Route::get('/{rawMaterial}/history', [RawMaterialController::class, 'history'])->name('history');
    });

    Route::resource('suppliers', SupplierController::class)->except(['create', 'show', 'edit']);

    // 2. Modul Produk & Varian
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
        Route::post('/variants', [ProductController::class, 'storeVariant'])->name('store-variant');
        Route::put('/variants/{variant}', [ProductController::class, 'updateVariant'])->name('update-variant');
        Route::delete('/variants/{variant}', [ProductController::class, 'destroyVariant'])->name('destroy-variant');
        Route::get('/variants/{variant}/history', [ProductController::class, 'variantHistory'])->name('variant-history');
    });

    // 3. Modul Produksi & QC
    Route::prefix('production')->name('production.')->group(function () {
        Route::get('/', [ProductionController::class, 'index'])->name('index');
        Route::get('/create', [ProductionController::class, 'create'])->name('create');
        Route::post('/', [ProductionController::class, 'store'])->name('store');
        Route::get('/{batch}', [ProductionController::class, 'show'])->name('show');
        Route::patch('/{batch}/qc', [ProductionController::class, 'updateQc'])->name('update-qc');
    });

    // 4. Modul Pelanggan & Pesanan (Orders)
    Route::resource('customers', CustomerController::class)->except(['create', 'show', 'edit']);

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/create', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::patch('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');
        Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->name('update-status');
    });

    // 5. Modul Surat Jalan & Pengiriman (Shipments)
    Route::prefix('shipments')->name('shipments.')->group(function () {
        Route::get('/', [ShipmentController::class, 'index'])->name('index');
        Route::get('/create/{order}', [ShipmentController::class, 'create'])->name('create');
        Route::post('/{order}', [ShipmentController::class, 'store'])->name('store');
        Route::get('/{shipment}', [ShipmentController::class, 'show'])->name('show');
        Route::patch('/{shipment}/confirm', [ShipmentController::class, 'confirm'])->name('confirm');
        Route::get('/{shipment}/pdf', [ShipmentController::class, 'printPdf'])->name('pdf');
    });

    // 6. Modul Laporan & Analitik (BI)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export/stock-excel', [ReportController::class, 'exportStockExcel'])->name('export-stock-excel');
        Route::get('/export/sales-excel', [ReportController::class, 'exportSalesExcel'])->name('export-sales-excel');
        Route::get('/export/stock-pdf', [ReportController::class, 'exportStockPdf'])->name('export-stock-pdf');
    });

    // 7. Modul Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // 8. Modul Manajemen Pengguna (Administrator)
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::patch('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('toggle-active');
        Route::patch('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
    });

    // 9. Peringatan Stok (Stock Alerts)
    Route::patch('/stock-alerts/{stockAlert}/resolve', [StockAlertController::class, 'resolve'])->name('stock-alerts.resolve');

    // 10. Data Analyst API Endpoints
    Route::prefix('api/reports')->group(function () {
        Route::get('/stock-status', [ReportController::class, 'apiStockStatus']);
        Route::get('/sales-summary', [ReportController::class, 'apiSalesSummary']);
        Route::get('/stock-trend', [ReportController::class, 'apiStockTrend']);
    });
});

require __DIR__.'/auth.php';
