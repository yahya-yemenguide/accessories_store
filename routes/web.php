<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\Shared\DarSession;

Route::middleware(DarSession::class)->group(function () {
    require __DIR__.'/auth.php';
    require __DIR__.'/front.php';
    require __DIR__.'/admin.php';
});
