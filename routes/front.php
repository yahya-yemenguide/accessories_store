<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Middleware\OfflineDemoPreview;
use App\Http\Middleware\Front\RequireCustomerAccount;
use App\Http\Controllers\Front\Auth\ForcePasswordController;
use App\Http\Controllers\Front\Customer\AccountController;

Route::get('/', [HomeController::class, 'index']);
Route::post('/auth/login/customer-password',ForcePasswordController::class)->name('auth.front.force-password')->block(20,20);
Route::middleware(RequireCustomerAccount::class)->group(function () {
    Route::get('/customer/panel/{section?}',[AccountController::class,'index'])->name('front.customer.panel');
    Route::get('/customer/notifications',[AccountController::class,'notifications'])->name('front.notifications');
    Route::view('/checkout', 'front.checkout.index')->name('front.checkout');
    Route::view('/order-success', 'front.orders.success')->name('front.order.success');
});
Route::view('/cart','front.cart.index')->middleware(OfflineDemoPreview::class)->name('front.cart');
Route::view('/products', 'front.catalog.index')->name('front.products');
Route::get('/products/{id}', function (int $id) {
    abort_unless($id >= 1 && $id <= 7, 404);
    return view('front.catalog.details', ['id' => $id]);
})->whereNumber('id')->name('front.product.details');
Route::get('/information/{section?}', function ($section = 'about') {
    abort_unless(in_array($section, ['about','faq','privacy','terms','shipping','returns'], true), 404);
    return view('front.info.index', ['section' => $section]);
})->name('front.info');
Route::get('/dk-offline-fonts', function () {
    $files = [];
    foreach (['assets/fonts', 'assets/vendor/bootstrap-icons', 'assets/vendor/bootstrap'] as $dir) {
        $root = public_path($dir);
        if (!is_dir($root)) continue;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (!$file->isFile() || $file->isLink() || !preg_match('/\.(woff2?|ttf|otf|css)$/i', $file->getFilename())) continue;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(public_path()) + 1));
            $files[] = $relative;
        }
    }
    return response()->json(array_values(array_unique($files)));
});
