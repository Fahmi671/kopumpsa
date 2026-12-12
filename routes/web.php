<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExpiryRecordController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index')->middleware(PreventBackHistory::class);
    Route::get('/expiry-records', [ExpiryRecordController::class, 'index'])->name('expiry.index');
    Route::post('/expiry-records', [ExpiryRecordController::class, 'store'])->name('expiry.store');
    Route::put('/expiry-records/{expiry_record}', [ExpiryRecordController::class, 'update'])->name('expiry.update');
    Route::delete('/expiry-records/{expiry_record}', [ExpiryRecordController::class, 'destroy'])->name('expiry.destroy');
    Route::get('/inventory-reports', [InventoryReportController::class, 'index'])
        ->name('reports.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('/suppliers/{supplier}/details', [SupplierController::class, 'show'])
            ->name('suppliers.show');
        Route::post('/suppliers', [SupplierController::class, 'store'])
            ->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
            ->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])
            ->name('suppliers.destroy');
    });

    Route::middleware(PreventBackHistory::class)->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::put('/inventory/{product}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory/{product}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('movements.index');
        Route::post('/stock-movements', [StockMovementController::class, 'store'])->name('movements.store');
        Route::put('/stock-movements/{movement}', [StockMovementController::class, 'update'])->name('movements.update');
        Route::delete('/stock-movements/{movement}', [StockMovementController::class, 'destroy'])->name('movements.destroy');
    });
});
