<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Route;

// ==========================================
// LOGIN AND LOGOUT
// ==========================================

Route::get('/', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.attempt');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');


// ==========================================
// AUTHENTICATED USERS
// ADMIN AND STAFF
// ==========================================

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/products', 'product_management.manageproducts')->name('products.index');
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::view('/expiry-records', 'expiry_inventory_reporting.manageexpiryrecords')->name('expiry.index');
    Route::view('/inventory-reports', 'expiry_inventory_reporting.inventoryreports')->name('reports.index');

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
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{product}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('/inventory/{product}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('movements.index');
        Route::post('/stock-movements', [StockMovementController::class, 'store'])->name('movements.store');
        Route::put('/stock-movements/{movement}', [StockMovementController::class, 'update'])->name('movements.update');
    });
});
