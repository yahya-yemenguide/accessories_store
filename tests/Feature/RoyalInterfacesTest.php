<?php
namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoyalInterfacesTest extends TestCase
{
    public function test_information_pages_render(): void
    {
        foreach (['about','faq','privacy','terms','shipping','returns'] as $section) $this->get(route('front.info',['section'=>$section]))->assertOk();
    }
    public function test_admin_sections_require_login(): void
    {
        foreach (['dashboard','store','sales','customers','marketing','engagement','system','profile'] as $section) $this->get(route('admin.preview',['section'=>$section]))->assertRedirect(route('front.account'));
    }
    public function test_public_pages_and_private_pages(): void
    {
        foreach (['/','/products','/products/6','/cart','/customer/account'] as $path) $this->get($path)->assertOk();
        foreach (['/checkout','/order-success','/customer/panel/settings'] as $path) $this->get($path)->assertRedirect(route('front.account'));
    }
    public function test_royal_error_pages_keep_http_status_codes(): void
    {
        config(['app.debug'=>false]);
        Route::get('/__test_royal_forbidden',fn()=>abort(403));
        Route::get('/__test_royal_failure',fn()=>abort(500));
        $this->get('/__test_royal_forbidden')->assertForbidden()->assertSee('لا تملك صلاحية الوصول');
        $this->get('/__test_royal_missing')->assertNotFound()->assertSee('الصفحة غير موجودة');
        $this->get('/products/999')->assertNotFound()->assertSee('الصفحة غير موجودة');
        $this->get('/__test_royal_failure')->assertStatus(500)->assertSee('حدث خطأ غير متوقع');
    }
}
