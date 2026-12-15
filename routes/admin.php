<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Auth\{VerificationController,ForcePasswordController};
use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Middleware\Admin\RequireAdminAccount;

// Pending sign-in is deliberately not an authenticated staff session yet.
Route::prefix('auth/login')->name('auth.')->group(function(){
    Route::post('/verify',[VerificationController::class,'verify'])->name('verify')->block(20,20);
    Route::post('/resend',[VerificationController::class,'resend'])->name('resend')->block(20,20);
    Route::post('/password',ForcePasswordController::class)->name('force-password')->block(20,20);
});

Route::middleware(RequireAdminAccount::class)->group(function () {
    Route::get('/admin/notifications',[DashboardController::class,'notifications'])->name('admin.notifications');
    Route::get('/admin/{section?}',[DashboardController::class,'index'])->name('admin.preview');
});
