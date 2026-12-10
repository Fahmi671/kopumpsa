<?php

use App\Http\Controllers\ExpiryRecordController;
use App\Http\Controllers\InventoryReportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/products', 'product_management.manageproducts')->name('products.index');
Route::view('/inventory', 'stock_inventory_management.manageinventory')->name('inventory.index');
Route::view('/stock-movements', 'stock_inventory_management.stockmovements')->name('movements.index');
Route::view('/suppliers', 'supplier_management.managesuppliers')->name('suppliers.index');

Route::resource('expiry-records', ExpiryRecordController::class)->except('show')->names('expiry');
Route::get('/inventory-reports', [InventoryReportController::class, 'index'])->name('reports.index');
