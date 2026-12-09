<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\StockMovementController;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/products', 'product_management.manageproducts')->name('products.index');
    Route::view('/suppliers', 'supplier_management.managesuppliers')->name('suppliers.index');
    Route::view('/expiry-records', 'expiry_inventory_reporting.manageexpiryrecords')->name('expiry.index');
    Route::view('/inventory-reports', 'expiry_inventory_reporting.inventoryreports')->name('reports.index');

    // Stock and Inventory Management module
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
