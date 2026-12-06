<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/products', 'product_management.manageproducts')->name('products.index');
Route::view('/inventory', 'stock_inventory_management.manageinventory')->name('inventory.index');
Route::view('/stock-movements', 'stock_inventory_management.stockmovements')->name('movements.index');
Route::view('/suppliers', 'supplier_management.managesuppliers')->name('suppliers.index');
Route::view('/expiry-records', 'expiry_inventory_reporting.manageexpiryrecords')->name('expiry.index');
Route::view('/inventory-reports', 'expiry_inventory_reporting.inventoryreports')->name('reports.index');
