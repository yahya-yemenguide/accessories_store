<?php

use App\Http\Controllers\Auth\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/customer/account',[AccountController::class,'page'])->name('front.account')->block(60,60);

Route::prefix('auth')->name('auth.')->controller(AccountController::class)->group(function () {
    Route::get('/setup','setupPage')->name('setup')->block(60,60);
    Route::post('/setup','setupStore')->name('setup.store')->block(60,60);
    Route::get('/login','sessionState')->name('session')->block(60,60);
    Route::post('/login','login')->name('login')->block(60,60);
    Route::post('/login/cancel','cancel')->name('cancel')->block(60,60);
    Route::post('/login/verify','verifyLogin')->name('verify')->block(60,60);
    Route::post('/login/resend','resendLogin')->name('resend')->block(60,60);
    Route::post('/login/password','forceChangePassword')->name('force-password')->block(60,60);
    Route::post('/login/customer-password','forceChangePassword')->name('front.force-password')->block(60,60);
    Route::post('/register','register')->name('register')->block(60,60);
    Route::post('/register/verify','verifyRegistration')->name('register.verify')->block(60,60);
    Route::post('/account/resend','resendOtp')->name('account.resend')->block(60,60);
    Route::post('/recovery','forgotPassword')->name('recovery.start')->block(60,60);
    Route::post('/recovery/verify','verifyResetCode')->name('recovery.verify')->block(60,60);
    Route::post('/recovery/reset','resetPassword')->name('recovery.reset')->block(60,60);
    Route::get('/google','googleLogin')->name('google.start')->block(60,60);
    Route::get('/google/callback','googleCallback')->name('google.callback')->block(60,60);
    Route::post('/google/link','linkGoogle')->name('google.link')->block(60,60);
    Route::post('/google/finish','setGooglePassword')->name('google.finish')->block(60,60);
    Route::post('/logout','logout')->name('logout')->block(60,60);
});
