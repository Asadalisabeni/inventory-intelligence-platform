<?php

declare(strict_types=1);

use App\Http\Controllers\AccountingReportController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\BusinessRecordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\InventoryTransactionController;
use App\Http\Controllers\InventoryTransferController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::resource('products', ProductController::class)
        ->except(['show'])->middleware('can:products.manage');
    Route::resource('suppliers', SupplierController::class)
        ->except(['show'])->middleware('can:purchasing.supplier');

    Route::get('inventory-transactions', [InventoryTransactionController::class, 'index'])
        ->middleware('can:inventory.view')->name('inventory-transactions.index');
    Route::get('inventory-transactions/create', [InventoryTransactionController::class, 'create'])
        ->middleware('can:inventory.view')->name('inventory-transactions.create');
    Route::post('inventory-transactions', [InventoryTransactionController::class, 'store'])
        ->middleware('can:inventory.view')->name('inventory-transactions.store');
    Route::get('inventory-transactions/{inventoryTransaction}', [InventoryTransactionController::class, 'show'])
        ->middleware('can:inventory.view')->name('inventory-transactions.show');
    Route::post('inventory-transactions/{inventoryTransaction}/reverse', [InventoryTransactionController::class, 'reverse'])
        ->middleware('can:inventory.reverse')->name('inventory-transactions.reverse');

    Route::resource('inventory-transfers', InventoryTransferController::class)
        ->only(['index', 'create', 'store'])->middleware('can:inventory.transfer');
    Route::resource('stock-opnames', StockOpnameController::class)
        ->only(['index', 'create', 'store'])->middleware('can:inventory.opname');
    Route::get('warehouses', [WarehouseController::class, 'index'])
        ->middleware('can:inventory.transfer')->name('warehouses.index');
    Route::post('warehouses', [WarehouseController::class, 'store'])
        ->middleware('can:inventory.transfer')->name('warehouses.store');
    Route::put('warehouses/{warehouse}', [WarehouseController::class, 'update'])
        ->middleware('can:inventory.transfer')->name('warehouses.update');

    Route::resource('purchase-requests', PurchaseRequestController::class)
        ->only(['index', 'create', 'store', 'update'])->middleware('can:purchasing.request');
    Route::resource('purchase-orders', PurchaseOrderController::class)
        ->only(['index', 'create', 'store', 'update'])->middleware('can:purchasing.order');
    Route::resource('goods-receipts', GoodsReceiptController::class)
        ->only(['index', 'create', 'store'])->middleware('can:purchasing.receipt');

    Route::get('records/{recordType}', [BusinessRecordController::class, 'index'])
        ->name('business-records.index');
    Route::get('records/{recordType}/create', [BusinessRecordController::class, 'create'])
        ->name('business-records.create');
    Route::post('records/{recordType}', [BusinessRecordController::class, 'store'])
        ->name('business-records.store');
    Route::get('records/{recordType}/{businessRecord}/edit', [BusinessRecordController::class, 'edit'])
        ->name('business-records.edit');
    Route::put('records/{recordType}/{businessRecord}', [BusinessRecordController::class, 'update'])
        ->name('business-records.update');
    Route::delete('records/{recordType}/{businessRecord}', [BusinessRecordController::class, 'destroy'])
        ->name('business-records.destroy');

    Route::resource('journals', JournalController::class)
        ->only(['index', 'create', 'store'])->middleware('can:accounting.journal');
    Route::get('accounting/cash-flow', [AccountingReportController::class, 'cashFlow'])
        ->name('accounting.cash-flow');
    Route::get('accounting/general-ledger', [AccountingReportController::class, 'generalLedger'])
        ->name('accounting.general-ledger');
    Route::get('accounting/trial-balance', [AccountingReportController::class, 'trialBalance'])
        ->name('accounting.trial-balance');

    Route::resource('users', UserController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])->middleware('can:users.manage');
    Route::get('permissions', [PermissionController::class, 'index'])
        ->middleware('can:permissions.manage')->name('permissions.index');
    Route::put('permissions', [PermissionController::class, 'update'])
        ->middleware('can:permissions.manage')->name('permissions.update');
});
