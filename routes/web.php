<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Middleware\OfflineDemoPreview;

Route::get('/', [HomeController::class, 'index']);
Route::view('/customer/account', 'front.auth.index')->middleware(OfflineDemoPreview::class)->name('front.account');
Route::get('/customer/panel/{section?}', function ($section = 'profile') {
    abort_unless(in_array($section, ['profile', 'orders', 'favorites', 'chat', 'settings'], true), 404);
    return view('front.customer.index', ['section' => $section]);
})->middleware(OfflineDemoPreview::class)->name('front.customer.panel');
Route::view('/customer/notifications', 'front.notifications.index')->middleware(OfflineDemoPreview::class)->name('front.notifications');
Route::view('/cart', 'front.cart.index')->middleware(OfflineDemoPreview::class)->name('front.cart');
Route::view('/checkout', 'front.checkout.index')->middleware(OfflineDemoPreview::class)->name('front.checkout');
Route::view('/order-success', 'front.orders.success')->name('front.order.success');
Route::view('/products', 'front.catalog.index')->name('front.products');
Route::get('/products/{id}', function (int $id) {
    abort_unless($id >= 1 && $id <= 7, 404);
    return view('front.catalog.details', ['id' => $id]);
})->whereNumber('id')->name('front.product.details');
// Temporary public design preview only; remove before implementing real admin access.
Route::view('/admin/notifications', 'admin.notifications.index', ['section'=>'notifications','title'=>'الإشعارات'])->name('admin.notifications');
Route::get('/admin/{section?}', function ($section = 'dashboard') {
    if ($section === 'settings') return redirect()->route('admin.preview', ['section' => 'system']);
    $sections = ['dashboard'=>'لوحة القيادة','store'=>'إدارة المتجر','sales'=>'المبيعات والطلبات','customers'=>'إدارة المستخدمين','marketing'=>'التسويق','engagement'=>'تفاعل العميلات','system'=>'إدارة النظام','profile'=>'الملف الشخصي'];
    abort_unless(isset($sections[$section]), 404);
    return view('admin.dashboard.index', ['section'=>$section,'title'=>$sections[$section]]);
})->name('admin.preview');

Route::get('/information/{section?}', function ($section = 'about') {
    abort_unless(in_array($section, ['about','faq','privacy','terms','shipping','returns'], true), 404);
    return view('front.info.index', ['section' => $section]);
})->name('front.info');

// Only public, static font files: no personal or server-side files.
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






Route::get('/test-404', function () {
    return response()->view('errors.404', [], 404);
});

Route::get('/test-403', function () {
    return response()->view('errors.403', [], 403);
});

Route::get('/test-500', function () {
    return response()->view('errors.500', [], 500);
});
