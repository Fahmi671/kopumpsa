<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SupplierController;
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

    // Dashboard
    Route::view('/dashboard', 'dashboard')
        ->name('dashboard');

    // ==========================================
    // SUPPLIER MANAGEMENT
    // ==========================================

    // Both Admin and Staff can access the basic supplier list
    Route::get('/suppliers', [SupplierController::class, 'index'])
        ->name('suppliers.index');


    // ==========================================
    // ADMIN ONLY
    // ==========================================

    Route::middleware('role:admin')->group(function () {

        // View full supplier details
        Route::get('/suppliers/{supplier}/details', [
            SupplierController::class,
            'show'
        ])->name('suppliers.show');

        // Add supplier
        Route::post('/suppliers', [
            SupplierController::class,
            'store'
        ])->name('suppliers.store');

        // Update supplier
        Route::put('/suppliers/{supplier}', [
            SupplierController::class,
            'update'
        ])->name('suppliers.update');

        // Delete supplier
        Route::delete('/suppliers/{supplier}', [
            SupplierController::class,
            'destroy'
        ])->name('suppliers.destroy');

    });


    // ==========================================
    // OTHER MODULES
    // ==========================================

    Route::view('/products', 'product_management.manageproducts')
        ->name('products.index');

    Route::view('/inventory', 'stock_inventory_management.manageinventory')
        ->name('inventory.index');

    Route::view('/stock-movements', 'stock_inventory_management.stockmovements')
        ->name('movements.index');

    Route::view('/expiry-records', 'expiry_inventory_reporting.manageexpiryrecords')
        ->name('expiry.index');

    Route::view('/inventory-reports', 'expiry_inventory_reporting.inventoryreports')
        ->name('reports.index');

});
