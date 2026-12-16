<?php
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Middleware\Admin\RequireAdminAccount;

// Pending sign-in is deliberately not an authenticated staff session yet.


Route::middleware(RequireAdminAccount::class)->group(function () {
    Route::get('/admin/notifications',[DashboardController::class,'notifications'])->name('admin.notifications');
    Route::get('/admin/{section?}',[DashboardController::class,'index'])->name('admin.preview');
});
