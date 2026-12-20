<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Controllers\Admin\Accounts\{ManagementController,ProfileController};
use App\Http\Middleware\Admin\{RequireAdminAccount,RequireAccountManagement};

// JSON endpoints enforce individual permissions, independent of composite page access.
Route::prefix('admin/user-management')->name('admin.management.')->middleware(RequireAccountManagement::class)->group(function(){
    Route::get('roles',[ManagementController::class,'roles'])->name('roles');
    Route::post('roles',[ManagementController::class,'saveRole'])->name('roles.create')->block(60,60);
    Route::put('roles/{id}',[ManagementController::class,'saveRole'])->whereNumber('id')->name('roles.update')->block(60,60);
    Route::patch('roles/{id}/status',[ManagementController::class,'roleState'])->whereNumber('id')->name('roles.status')->block(60,60);
    Route::delete('roles/{id}',[ManagementController::class,'deleteRole'])->whereNumber('id')->name('roles.delete')->block(60,60);
    Route::get('employees',[ManagementController::class,'employees'])->name('employees');
    Route::get('employees/{id}',[ManagementController::class,'employeeDetail'])->whereNumber('id')->name('employees.detail');
    Route::post('employees/validate',[ManagementController::class,'validateEmployeeFields'])->name('employees.validate')->middleware('throttle:120,1');
    Route::post('employees',[ManagementController::class,'saveEmployee'])->name('employees.create')->block(60,60);
    Route::put('employees/{id}',[ManagementController::class,'saveEmployee'])->whereNumber('id')->name('employees.update')->block(60,60);
    Route::post('employees/{id}/invitation',[ManagementController::class,'resendEmployeeInvitation'])->whereNumber('id')->name('employees.invitation')->block(60,60);
    Route::patch('{kind}/{id}/status',[ManagementController::class,'userState'])->whereIn('kind',['customers','employees'])->whereNumber('id')->name('users.status')->block(60,60);
    Route::get('customers',[ManagementController::class,'customers'])->name('customers');
    Route::get('customers/{id}',[ManagementController::class,'customerDetail'])->whereNumber('id')->name('customers.detail');
    Route::get('audit',[ManagementController::class,'audit'])->name('audit');
    Route::get('profile',[ProfileController::class,'show'])->name('profile');
    Route::patch('profile',[ProfileController::class,'update'])->name('profile.update')->block(60,60);
    Route::post('profile/password',[ProfileController::class,'password'])->name('profile.password')->block(60,60);
    Route::post('profile/sessions',[ProfileController::class,'sessions'])->name('profile.sessions')->block(60,60);
    Route::post('profile/email/start',[ProfileController::class,'emailStart'])->name('profile.email.start')->block(60,60);
    Route::post('profile/email/verify',[ProfileController::class,'emailVerify'])->name('profile.email.verify')->block(60,60);
    Route::get('profile/avatar',[ProfileController::class,'avatar'])->name('avatar');
    Route::post('profile/avatar',[ProfileController::class,'avatarUpdate'])->name('avatar.update')->block(60,60);
    Route::delete('profile/avatar',[ProfileController::class,'avatarRemove'])->name('avatar.remove')->block(60,60);
});

// Store endpoints are secured independently of the composite admin page.
Route::prefix('admin/store-management')->name('admin.store.')->middleware(RequireAccountManagement::class)->group(function(){
    $controller=\App\Http\Controllers\Admin\Store\StoreController::class;
    Route::get('state',[$controller,'index'])->name('state');
    Route::post('categories',[$controller,'category'])->name('category.create')->block(60,60);
    Route::post('categories/{id}',[$controller,'category'])->whereNumber('id')->name('category.update')->block(60,60);
    Route::post('products',[$controller,'product'])->name('product.create')->block(60,60);
    Route::post('products/{id}',[$controller,'product'])->whereNumber('id')->name('product.update')->block(60,60);
    Route::post('inventory/{id}',[$controller,'movement'])->whereNumber('id')->name('movement')->block(60,60);
    Route::get('inventory/{id}/history',[$controller,'history'])->whereNumber('id')->name('history');
    Route::patch('{kind}/{id}/visibility',[$controller,'visibility'])->whereIn('kind',['categories','products'])->whereNumber('id')->name('visibility')->block(60,60);
    Route::delete('{kind}/{id}',[$controller,'archive'])->whereIn('kind',['categories','products'])->whereNumber('id')->name('archive')->block(60,60);
});

Route::prefix('admin/sales-management')->name('admin.sales.')->middleware(RequireAccountManagement::class)->group(function(){
    $c=\App\Http\Controllers\Admin\Sales\SalesController::class;
    Route::get('state',[$c,'index'])->name('state');
    Route::post('orders/{id}',[$c,'action'])->whereNumber('id')->block(60,60);
    Route::post('orders/{id}/return',[$c,'createReturn'])->whereNumber('id')->block(60,60);
    Route::get('replacements',[$c,'replacements']);
    Route::post('settings',[$c,'settings'])->name('settings')->block(60,60);
    Route::get('proof/{id}',[$c,'proof'])->whereNumber('id')->name('proof');
    Route::get('invoice/{id}',[$c,'invoice'])->whereNumber('id')->name('invoice');
});
Route::prefix('admin/marketing-management')->middleware(RequireAccountManagement::class)->group(function(){
    $c=\App\Http\Controllers\Admin\Marketing\MarketingController::class;
    Route::get('offers',[$c,'offers']);
    Route::post('offers/{id?}',[$c,'saveOffer'])->whereNumber('id')->block(60,60);
    Route::post('offers/{id}/action',[$c,'offerAction'])->whereNumber('id')->block(60,60);
    Route::get('ads',[$c,'ads']);
    Route::post('ads/{id?}',[$c,'saveAd'])->whereNumber('id')->block(60,60);
    Route::post('ads/{id}/action',[$c,'adAction'])->whereNumber('id')->block(60,60);
    Route::get('content',[$c,'content']);
    Route::post('content/{section}',[$c,'saveContent'])->whereIn('section',['hero','why','contact','footer','navigation','reviews'])->block(60,60);
    Route::get('strip',[$c,'strip']);
    Route::post('strip',[$c,'saveStrip'])->block(60,60);
});
Route::prefix('admin/engagement-live')->middleware(RequireAccountManagement::class)->group(function(){
    $c=\App\Http\Controllers\Admin\Engagement\EngagementController::class;
    Route::post('chat/activity',[$c,'activity'])->middleware('throttle:30,1,chat-activity');
    Route::post('chat/presence',[$c,'presence'])->middleware('throttle:45,1,chat-presence');
    Route::get('chat/{id}/live',[$c,'liveChat'])->whereNumber('id')->middleware('throttle:45,1,chat-live');
    Route::get('chat',[$c,'chat']); Route::post('chat/{id}',[$c,'chatAction'])->whereNumber('id')->block(60,60);
    Route::get('chat/{id}/orders',[$c,'chatOrders'])->whereNumber('id');
    Route::post('templates',[$c,'templates'])->block(60,60);
    Route::get('reviews',[$c,'reviews']); Route::post('reviews/{id}',[$c,'reviewAction'])->whereNumber('id')->block(60,60);
});
Route::prefix('admin/system-live')->middleware(RequireAccountManagement::class)->group(function(){
    $c=\App\Http\Controllers\Admin\System\SystemController::class;
    Route::post('financial/refresh',[$c,'refreshRates'])->block(60,60);
    Route::get('{kind}',[$c,'read'])->whereIn('kind',['identity','delivery','financial','pages','notifications']);
    Route::post('{kind}',[$c,'save'])->whereIn('kind',['identity','delivery','financial','pages','notifications'])->block(60,60);
});
Route::prefix('admin/backup-live')->middleware(RequireAccountManagement::class)->group(function(){
    $c=\App\Http\Controllers\Admin\System\BackupController::class;
    Route::get('state',[$c,'state']);Route::post('create',[$c,'create'])->block(60,60);Route::post('auto',[$c,'auto'])->block(60,60);
    Route::post('{id}/sync',[$c,'sync'])->whereNumber('id')->block(120,60);
    Route::get('{id}/download',[$c,'download'])->whereNumber('id');Route::post('{id}/delete',[$c,'remove'])->whereNumber('id')->block(60,60);
});
Route::prefix('admin/dashboard-live')->middleware(RequireAccountManagement::class)->group(function(){
    $c=\App\Http\Controllers\Admin\Dashboard\LiveDashboardController::class;
    Route::get('data',[$c,'data']); Route::post('goal',[$c,'saveGoal'])->middleware('throttle:20,1')->block(30,30); Route::get('notifications',[$c,'notifications']); Route::post('notifications/read',[$c,'read']);
});
Route::middleware(RequireAdminAccount::class)->group(function () {
    Route::get('/admin/notifications',[DashboardController::class,'notifications'])->name('admin.notifications');
    Route::get('/admin/{section?}',[DashboardController::class,'index'])->name('admin.preview');
});

