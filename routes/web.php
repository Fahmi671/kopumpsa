<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;

<<<<<<< Updated upstream
Route::get('/', function () {
    return view('welcome');
});
=======
Route::view('/', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::post('/products', [ProductController::class, 'store'])->name('products.store');
Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

Route::view('/inventory', 'stock_inventory_management.manageinventory')->name('inventory.index');
Route::view('/stock-movements', 'stock_inventory_management.stockmovements')->name('movements.index');
Route::view('/suppliers', 'supplier_management.managesuppliers')->name('suppliers.index');
Route::view('/expiry-records', 'expiry_inventory_reporting.manageexpiryrecords')->name('expiry.index');
Route::view('/inventory-reports', 'expiry_inventory_reporting.inventoryreports')->name('reports.index');
>>>>>>> Stashed changes
