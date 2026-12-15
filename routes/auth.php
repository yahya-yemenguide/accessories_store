<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

Route::get('/customer/account',[LoginController::class,'page'])->name('front.account');
Route::prefix('auth')->name('auth.')->controller(LoginController::class)->group(function(){
    Route::post('/login','login')->name('login')->block(20,20);
    Route::post('/login/cancel','cancel')->name('cancel')->block(20,20);
    Route::post('/logout','logout')->name('logout')->block(20,20);
});
