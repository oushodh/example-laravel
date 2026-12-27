<?php

use App\Http\Controllers\MedicineController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/add-product', [ProductController::class, 'create'])->name('products.create');
Route::post('/products', [ProductController::class, 'store'])->name('products.store');
Route::get('/products/{product:sku}', [ProductController::class, 'show'])->name('products.show');

Route::get('/search', [MedicineController::class, 'search'])->name('medicines.search');
Route::get('/images/{file}', [MedicineController::class, 'image'])->name('medicines.image');
