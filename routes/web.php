<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryDocumentController as Inv;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PurchaseOrderController as PO;
use App\Http\Controllers\RequisitionController as PR;
use App\Http\Controllers\StockController;
use App\Http\Middleware\CheckPermission as Can;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ---- master data (permission checked per entity inside the controller) -------------
    Route::prefix('masters/{entity}')->name('masters.')->group(function () {
        Route::get('/', [MasterController::class, 'index'])->name('index');
        Route::get('/create', [MasterController::class, 'create'])->name('create');
        Route::post('/', [MasterController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [MasterController::class, 'edit'])->name('edit');
        Route::put('/{id}', [MasterController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterController::class, 'destroy'])->name('destroy');
    });

    // ---- procurement -------------------------------------------------------------------
    Route::get('purchase-orders', [PO::class, 'index'])->name('purchase-orders.index')->middleware(Can::class . ':purchase.view');
    Route::get('purchase-orders/create', [PO::class, 'create'])->name('purchase-orders.create')->middleware(Can::class . ':purchase.create');
    Route::post('purchase-orders', [PO::class, 'store'])->name('purchase-orders.store')->middleware(Can::class . ':purchase.create');
    Route::get('purchase-orders/{purchase_order}', [PO::class, 'show'])->name('purchase-orders.show')->middleware(Can::class . ':purchase.view');
    Route::get('purchase-orders/{purchase_order}/edit', [PO::class, 'edit'])->name('purchase-orders.edit')->middleware(Can::class . ':purchase.edit');
    Route::put('purchase-orders/{purchase_order}', [PO::class, 'update'])->name('purchase-orders.update')->middleware(Can::class . ':purchase.edit');
    Route::post('purchase-orders/{purchase_order}/submit', [PO::class, 'submit'])->name('purchase-orders.submit')->middleware(Can::class . ':purchase.submit');
    Route::post('purchase-orders/{purchase_order}/cancel', [PO::class, 'cancel'])->name('purchase-orders.cancel')->middleware(Can::class . ':purchase.cancel');
    Route::get('purchase-orders/{purchase_order}/receive', [PO::class, 'receiveForm'])->name('purchase-orders.receive')->middleware(Can::class . ':purchase.receive');
    Route::post('purchase-orders/{purchase_order}/receive', [PO::class, 'receive'])->name('purchase-orders.receive.store')->middleware(Can::class . ':purchase.receive');

    Route::get('requisitions', [PR::class, 'index'])->name('requisitions.index')->middleware(Can::class . ':purchase.view');
    Route::get('requisitions/create', [PR::class, 'create'])->name('requisitions.create')->middleware(Can::class . ':purchase.create');
    Route::post('requisitions', [PR::class, 'store'])->name('requisitions.store')->middleware(Can::class . ':purchase.create');
    Route::get('requisitions/{requisition}', [PR::class, 'show'])->name('requisitions.show')->middleware(Can::class . ':purchase.view');
    Route::post('requisitions/{requisition}/submit', [PR::class, 'submit'])->name('requisitions.submit')->middleware(Can::class . ':purchase.submit');

    // ---- approvals (the engine decides who may act) ------------------------------------
    Route::middleware(Can::class . ':approvals.view')->prefix('approvals')->name('approvals.')->group(function () {
        Route::get('/', [ApprovalController::class, 'inbox'])->name('inbox');
        Route::post('{instance}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('{instance}/reject', [ApprovalController::class, 'reject'])->name('reject');
        Route::post('{instance}/return', [ApprovalController::class, 'returnBack'])->name('return');
    });

    // ---- inventory ---------------------------------------------------------------------
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::middleware(Can::class . ':inventory.view')->group(function () {
            Route::get('balances', [StockController::class, 'balances'])->name('balances');
            Route::get('ledger', [StockController::class, 'ledger'])->name('ledger');
            Route::get('batch-options', [StockController::class, 'batchOptions'])->name('batch-options');
            Route::get('batches/{batch}/trace', [StockController::class, 'trace'])->name('trace');
            Route::get('adjustments', [Inv::class, 'adjustments'])->name('adjustments');
            Route::get('transfers', [Inv::class, 'transfers'])->name('transfers');
        });
        Route::middleware(Can::class . ':inventory.transfer')->group(function () {
            Route::get('transfers/create', [Inv::class, 'transferForm'])->name('transfers.create');
            Route::post('transfers', [Inv::class, 'transferStore'])->name('transfers.store');
        });
        Route::middleware(Can::class . ':inventory.issue')->group(function () {
            Route::get('issues/create', [Inv::class, 'issueForm'])->name('issues.create');
            Route::post('issues', [Inv::class, 'issueStore'])->name('issues.store');
        });
        Route::middleware(Can::class . ':inventory.adjust')->group(function () {
            Route::get('adjustments/create', [Inv::class, 'adjustmentForm'])->name('adjustments.create');
            Route::post('adjustments', [Inv::class, 'adjustmentStore'])->name('adjustments.store');
            Route::post('adjustments/{adjustment}/post', [Inv::class, 'adjustmentPost'])->name('adjustments.post');
        });
        Route::get('adjustments/{adjustment}', [Inv::class, 'adjustmentShow'])->name('adjustments.show')->middleware(Can::class . ':inventory.view');
    });

    // ---- administration ----------------------------------------------------------------
    Route::middleware(Can::class . ':administration.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [AdminController::class, 'users'])->name('users');
        Route::get('users/create', [AdminController::class, 'userForm'])->name('users.create');
        Route::post('users', [AdminController::class, 'userSave'])->name('users.store');
        Route::get('users/{user}/edit', [AdminController::class, 'userForm'])->name('users.edit');
        Route::put('users/{user}', [AdminController::class, 'userSave'])->name('users.update');
        Route::get('roles', [AdminController::class, 'roles'])->name('roles');
        Route::get('roles/{role}', [AdminController::class, 'roleEdit'])->name('roles.edit');
        Route::put('roles/{role}', [AdminController::class, 'roleUpdate'])->name('roles.update');
    });
    Route::get('admin/audit', [AdminController::class, 'audit'])->name('admin.audit')->middleware(Can::class . ':audit.view');
});
