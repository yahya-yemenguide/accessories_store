<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoyalInterfacesTest extends TestCase
{
    public function test_information_pages_render(): void
    {
        foreach (['about', 'faq', 'privacy', 'terms', 'shipping', 'returns'] as $section) {
            $this->get(route('front.info', ['section' => $section]))->assertOk();
        }
    }

    public function test_admin_preview_sections_render(): void
    {
        // These are the current DESIGN preview routes, not authentication tests.
        foreach (['dashboard', 'store', 'sales', 'customers', 'marketing', 'engagement', 'system', 'profile'] as $section) {
            $this->get(route('admin.preview', ['section' => $section]))->assertOk();
        }
    }

    public function test_storefront_preview_pages_render(): void
    {
        foreach (['/', '/products', '/products/6', '/cart', '/checkout', '/order-success', '/customer/account', '/customer/panel/settings'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_royal_error_pages_keep_http_status_codes(): void
    {
        config(['app.debug' => false]);
        // Test-only routes in the isolated Laravel test application.
        Route::get('/__test_royal_forbidden', fn () => abort(403));
        Route::get('/__test_royal_failure', fn () => abort(500));
        $this->get('/__test_royal_forbidden')->assertForbidden()->assertSee('لا تملك صلاحية الوصول');
        $this->get('/__test_royal_missing')->assertNotFound()->assertSee('الصفحة غير موجودة');
        $this->get('/products/999')->assertNotFound()->assertSee('الصفحة غير موجودة');
        $this->get('/__test_royal_failure')->assertStatus(500)->assertSee('حدث خطأ غير متوقع');
    }
}
