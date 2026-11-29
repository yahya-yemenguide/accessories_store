<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Admin\DashboardController;

Route::get('/', [HomeController::class, 'index']);
Route::view('/customer/account', 'front.auth.index')->name('front.account');
Route::view('/cart', 'front.cart.index')->name('front.cart');
Route::view('/checkout', 'front.checkout.index')->name('front.checkout');
Route::view('/products', 'front.catalog.index')->name('front.products');
Route::get('/products/{id}', function (int $id) {
    abort_unless($id >= 1 && $id <= 7, 404);
    return view('front.catalog.details', ['id' => $id]);
})->whereNumber('id')->name('front.product.details');
Route::prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
});
