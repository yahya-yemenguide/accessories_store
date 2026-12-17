<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\Catalog\CatalogController;
use App\Http\Controllers\Front\Catalog\CartController;
use App\Http\Middleware\OfflineDemoPreview;
use App\Http\Middleware\Front\RequireCustomerAccount;

use App\Http\Controllers\Front\Customer\AccountController;

Route::get('/', [HomeController::class, 'index']);
Route::post('/contact', [\App\Http\Controllers\Front\Marketing\ContactController::class,'send'])->middleware('throttle:3,1')->name('front.contact.send');
Route::get('/advertisement/{id}',fn(int $id, \App\Services\Shared\Marketing\MarketingPublic $marketing)=>$marketing->click($id))->whereNumber('id')->middleware('throttle:90,1')->name('front.ad.click');

Route::middleware(RequireCustomerAccount::class)->group(function () {
    Route::get('/customer/panel/{section?}',[AccountController::class,'index'])->name('front.customer.panel');
    Route::get('/customer/notifications',[AccountController::class,'notifications'])->name('front.notifications');
    $sales=\App\Http\Controllers\Front\Sales\CheckoutController::class;
    Route::get('/checkout',[$sales,'index'])->name('front.checkout');
    Route::post('/checkout/quote',[$sales,'quote'])->name('front.checkout.quote')->middleware('throttle:90,1');
    Route::post('/checkout',[$sales,'submit'])->name('front.checkout.submit')->middleware('throttle:10,1')->block(60,60);
    Route::get('/order-success',[$sales,'success'])->name('front.order.success');
    Route::get('/customer/orders/state',[$sales,'orders'])->name('front.orders.state');
    Route::get('/customer/orders/replacements',[$sales,'replacements'])->name('front.orders.replacements');
    Route::post('/customer/orders/{id}/cancel',[$sales,'cancel'])->whereNumber('id')->middleware('throttle:20,1')->block(60,60);
    Route::post('/customer/orders/{id}/return',[$sales,'returnItem'])->whereNumber('id')->middleware('throttle:20,1')->block(60,60);
    Route::post('/customer/orders/{id}/payment',[$sales,'payment'])->whereNumber('id')->middleware('throttle:10,1')->block(60,60);
    Route::get('/customer/invoices/{id}',[$sales,'invoice'])->whereNumber('id')->name('front.orders.invoice');
    Route::get('/customer/notifications/state',[$sales,'notifications'])->name('front.notifications.state');
    Route::post('/customer/notifications/read',[$sales,'mark'])->name('front.notifications.read')->middleware('throttle:60,1');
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


