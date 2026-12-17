<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\Catalog\CatalogController;
use App\Http\Controllers\Front\Catalog\CartController;
use App\Http\Middleware\OfflineDemoPreview;
use App\Http\Middleware\Front\RequireCustomerAccount;

use App\Http\Controllers\Front\Customer\AccountController;

Route::get('/', [HomeController::class, 'index']);

Route::middleware(RequireCustomerAccount::class)->group(function () {
    Route::get('/customer/panel/{section?}',[AccountController::class,'index'])->name('front.customer.panel');
    Route::get('/customer/notifications',[AccountController::class,'notifications'])->name('front.notifications');
    Route::get('/checkout', fn()=>redirect()->route('front.cart'))->name('front.checkout');
    Route::get('/order-success', fn()=>redirect()->route('front.cart'))->name('front.order.success');
});
Route::get('/cart',[CartController::class,'index'])->name('front.cart');
Route::get('/products',[CatalogController::class,'index'])->name('front.products');
Route::get('/products/{id}',[CatalogController::class,'details'])->whereNumber('id')->name('front.product.details');
Route::get('/cart/state',[CartController::class,'state'])->name('front.cart.state');
Route::post('/cart/items',[CartController::class,'change'])->middleware('throttle:90,1')->name('front.cart.change')->block(30,30);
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

