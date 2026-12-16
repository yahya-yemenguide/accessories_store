<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

Route::view('/customer/account', 'front.auth.index', [
    'loginState' => ['stage' => 'login'],
])->name('front.account');

Route::prefix('auth')->name('auth.')->group(function () {

    $disabled = function () {
        return response()->json([
            'message' => 'Authentication is temporarily disabled.'
        ], 503);
    };

    Route::post('/login', $disabled)->name('login');
    Route::post('/login/cancel', $disabled)->name('cancel');
    Route::post('/login/verify', $disabled)->name('verify');
    Route::post('/login/resend', $disabled)->name('resend');
    Route::post('/login/password', $disabled)->name('force-password');
    Route::post('/login/customer-password', $disabled)->name('front.force-password');

    Route::post('/register', $disabled)->name('register');
    Route::post('/register/verify', $disabled)->name('register.verify');
    Route::post('/account/resend', $disabled)->name('account.resend');

    Route::post('/recovery', $disabled)->name('recovery.start');
    Route::post('/recovery/verify', $disabled)->name('recovery.verify');
    Route::post('/recovery/reset', $disabled)->name('recovery.reset');

    Route::get('/google', $disabled)->name('google.start');
    Route::get('/google/callback', $disabled)->name('google.callback');
    Route::post('/google/link', $disabled)->name('google.link');
    Route::post('/google/finish', $disabled)->name('google.finish');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['redirect' => route('front.account')])
            : redirect()->route('front.account');
    })->name('logout');
});