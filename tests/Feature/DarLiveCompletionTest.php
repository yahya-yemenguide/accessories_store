<?php
namespace Tests\Feature;

use App\Services\Admin\Auth\AdminAccess;
use Tests\TestCase;

/** Checks wiring only; no migration/reset and no writes to the live database. */
final class DarLiveCompletionTest extends TestCase
{
    public function test_restored_views_exist():void
    {
        foreach(['admin.chat.index','admin.chat.contact-messages','admin.engagement.index','errors.403','errors.404','errors.500','errors.royal'] as $view)$this->assertTrue(view()->exists($view),$view);
    }
    public function test_independent_section_permissions():void
    {
        $this->assertTrue(AdminAccess::canSeeSection('system',['content.view']));
        $this->assertTrue(AdminAccess::canSeeSection('engagement',['chat.view']));
        $this->assertTrue(AdminAccess::canSeeSection('engagement',['support.view']));
        $this->assertFalse(AdminAccess::canSeeSection('engagement',['orders.view']));
    }
    public function test_routes_are_present():void
    {
        $routes=collect(app('router')->getRoutes()->getRoutes())->map(fn($route)=>$route->uri());
        foreach(['admin/engagement-live/chat','admin/engagement-live/reviews','admin/system-live/{kind}','admin/dashboard-live/data','admin/backup-live/state','customer/chat/state','customer/reviews','customer/favorites/state'] as $route)$this->assertTrue($routes->contains($route),$route);
    }
}
