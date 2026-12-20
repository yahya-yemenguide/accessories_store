<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\Catalog\CatalogController;
use App\Http\Controllers\Front\Catalog\CartController;
use App\Http\Middleware\OfflineDemoPreview;
use App\Http\Middleware\Front\RequireCustomerAccount;

use App\Http\Controllers\Front\Customer\AccountController;

Route::get('/', [HomeController::class, 'index']);
Route::get('/store-manifest.webmanifest',[\App\Http\Controllers\Front\System\StoreIdentityController::class,'manifest'])->name('front.manifest');
Route::get('/store-icon/{size}',[\App\Http\Controllers\Front\System\StoreIdentityController::class,'icon'])->whereIn('size',['192','512'])->name('front.identity.icon');
Route::get('/sitemap.xml',\App\Http\Controllers\Front\Marketing\SitemapController::class)->name('front.sitemap')->middleware('throttle:30,1');
Route::get('/advertisement/{id}',fn(int $id, \App\Services\Shared\Marketing\MarketingPublic $marketing)=>$marketing->click($id))->whereNumber('id')->middleware('throttle:90,1')->name('front.ad.click');

Route::get('/dar-media/{encoded}',[\App\Http\Controllers\Admin\System\SystemController::class,'publicMedia'])->where('encoded','[A-Za-z0-9=_-]+');
Route::get('/engagement/reviews/image/{id}',[\App\Http\Controllers\Front\Engagement\EngagementController::class,'reviewImage'])->whereNumber('id');
Route::get('/engagement/chat/image/{id}',[\App\Http\Controllers\Front\Engagement\EngagementController::class,'chatImage'])->whereNumber('id')->middleware('auth');
Route::middleware(RequireCustomerAccount::class)->group(function () {
    $engagement=\App\Http\Controllers\Front\Engagement\EngagementController::class;
    $favorites=\App\Http\Controllers\Front\Engagement\FavoriteController::class;
    Route::get('/customer/favorites/state',[$favorites,'state']);
    Route::post('/customer/favorites/change',[$favorites,'change'])->middleware('throttle:90,1')->block(30,30);
    Route::get('/customer/chat/state',[$engagement,'chat'])->name('front.customer.chat.state')->middleware('throttle:60,1,chat-live');
    Route::post('/customer/chat/activity',[$engagement,'activity'])->middleware('throttle:30,1,chat-activity');
    Route::post('/customer/chat/presence',[$engagement,'presence'])->middleware('throttle:45,1,chat-presence');
    Route::post('/customer/chat/action',[$engagement,'chatAction'])->name('front.customer.chat.action')->middleware('throttle:90,1')->block(60,60);
    Route::post('/customer/products/{id}/reviews/action',[\App\Http\Controllers\Front\Engagement\ProductReviewController::class,'action'])->whereNumber('id')->middleware('throttle:30,1')->block(30,30);
    Route::post('/customer/reviews',[$engagement,'review'])->middleware('throttle:10,1')->block(60,60);
    $profile=\App\Http\Controllers\Front\Customer\ProfileController::class;
    Route::get('/customer/profile/state',[$profile,'state'])->name('front.customer.profile.state');
    Route::post('/customer/profile/save',[$profile,'save'])->middleware('throttle:20,1')->block(30,30);
    Route::get('/customer/profile/avatar',[$profile,'avatar'])->name('front.customer.avatar');
    Route::post('/customer/profile/avatar',[$profile,'saveAvatar'])->middleware('throttle:8,1')->block(30,30);
    Route::post('/customer/addresses/{id?}',[$profile,'saveAddress'])->whereNumber('id')->middleware('throttle:30,1')->block(30,30);
    Route::post('/customer/addresses/{id}/action',[$profile,'addressAction'])->whereNumber('id')->middleware('throttle:30,1')->block(30,30);
    Route::get('/customer/preferences',[$profile,'preferences'])->name('front.customer.preferences');
    Route::post('/customer/preferences',[$profile,'savePreferences'])->middleware('throttle:60,1')->block(30,30);
    $settings=\App\Http\Controllers\Front\Customer\SettingsController::class;
    Route::post('/customer/settings/password',[$settings,'password'])->middleware('throttle:5,1')->block(30,30);
    Route::post('/customer/settings/email/start',[$settings,'emailStart'])->middleware('throttle:3,2')->block(30,30);
    Route::post('/customer/settings/email/confirm',[$settings,'emailConfirm'])->middleware('throttle:8,2')->block(30,30);
    Route::get('/customer/panel/{section?}',[AccountController::class,'index'])->name('front.customer.panel');
    Route::get('/customer/notifications',[AccountController::class,'notifications'])->name('front.notifications');
    $sales=\App\Http\Controllers\Front\Sales\CheckoutController::class;
    Route::get('/checkout',[$sales,'index'])->name('front.checkout');
    Route::post('/checkout/recovery',[$sales,'recovery'])->name('front.checkout.recovery')->middleware('throttle:20,1');
    Route::post('/checkout/quote',[$sales,'quote'])->name('front.checkout.quote')->middleware('throttle:90,1');
    Route::post('/checkout',[$sales,'submit'])->name('front.checkout.submit')->middleware('throttle:10,1')->block(60,60);
    Route::get('/order-success',[$sales,'success'])->name('front.order.success');
    Route::get('/customer/orders/state',[$sales,'orders'])->name('front.orders.state');
    Route::get('/customer/orders/replacements',[$sales,'replacements'])->name('front.orders.replacements');
    Route::post('/customer/orders/{id}/cancel',[$sales,'cancel'])->whereNumber('id')->middleware('throttle:20,1')->block(60,60);
    Route::post('/customer/orders/{id}/return',[$sales,'returnItem'])->whereNumber('id')->middleware('throttle:20,1')->block(60,60);
    Route::post('/customer/orders/{id}/payment',[$sales,'payment'])->whereNumber('id')->middleware('throttle:10,1')->block(60,60);
    Route::get('/customer/orders/{id}/state',[$sales,'orderState'])->whereNumber('id')->middleware('throttle:60,1')->name('front.orders.detail');
    Route::get('/customer/orders/{id}/report',[$sales,'orderReport'])->whereNumber('id')->middleware('throttle:30,1')->name('front.orders.report');
    Route::get('/customer/invoices/{id}',[$sales,'invoice'])->whereNumber('id')->name('front.orders.invoice');
    Route::get('/customer/notifications/state',[$sales,'notifications'])->name('front.notifications.state');
    Route::post('/customer/notifications/read',[$sales,'mark'])->name('front.notifications.read')->middleware('throttle:60,1');
});
Route::get('/cart',[CartController::class,'index'])->name('front.cart');
Route::get('/products',[CatalogController::class,'index'])->name('front.products');
Route::get('/products/{id}/reviews',[\App\Http\Controllers\Front\Engagement\ProductReviewController::class,'state'])->whereNumber('id')->middleware('throttle:90,1');
Route::get('/products/{id}/cart-options',[CartController::class,'options'])->whereNumber('id')->middleware('throttle:90,1')->name('front.product.cart.options');
Route::get('/products/{id}',[CatalogController::class,'details'])->whereNumber('id')->name('front.product.details');
Route::get('/cart/state',[CartController::class,'state'])->name('front.cart.state');
Route::post('/cart/items',[CartController::class,'change'])->middleware('throttle:90,1')->name('front.cart.change')->block(30,30);
Route::get('/information/{section?}', function ($section = 'about') {
    abort_unless(in_array($section, ['about','faq','privacy','terms','shipping','returns'], true), 404);
    $rules=app(\App\Services\Shared\Sales\SalesRules::class);
    return view('front.info.index', ['section' => $section,'pageRows'=>$rules->setting('pages.'.$section,[]),'deliveryChoices'=>$rules->choices()]);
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

