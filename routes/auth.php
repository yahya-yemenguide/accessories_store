<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

Route::get('/customer/account',[LoginController::class,'page'])->name('front.account');
Route::prefix('auth')->name('auth.')->controller(LoginController::class)->group(function(){
    Route::post('/login','login')->name('login')->block(20,20);
    Route::post('/login/cancel','cancel')->name('cancel')->block(20,20);
    Route::post('/logout','logout')->name('logout')->block(20,20);
});

// DK_COMPLETE_AUTH_V1
use App\Http\Controllers\Front\Auth\{RegistrationController,GoogleController};
use App\Http\Controllers\Auth\RecoveryController;
Route::prefix('auth')->name('auth.')->group(function(){
    Route::post('/register',[RegistrationController::class,'start'])->name('register')->block(30,30);
    Route::post('/register/verify',[RegistrationController::class,'verify'])->name('register.verify')->block(30,30);
    Route::post('/account/resend',[RecoveryController::class,'resend'])->name('account.resend')->block(30,30);
    Route::post('/recovery',[RecoveryController::class,'start'])->name('recovery.start')->block(30,30);
    Route::post('/recovery/verify',[RecoveryController::class,'verify'])->name('recovery.verify')->block(30,30);
    Route::post('/recovery/reset',[RecoveryController::class,'reset'])->name('recovery.reset')->block(30,30);
    Route::get('/google',[GoogleController::class,'start'])->name('google.start');
    Route::get('/google/callback',[GoogleController::class,'callback'])->name('google.callback');
    Route::post('/google/link',[GoogleController::class,'link'])->name('google.link')->block(30,30);
    Route::post('/google/finish',[GoogleController::class,'finish'])->name('google.finish')->block(30,30);
});
