<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(string $section = 'dashboard'): View
    {
        // Design-only preview. Never expose this unauthenticated route in production.
        abort_unless(app()->environment('local'), 404);
        $sections = [
            'dashboard' => 'لوحة القيادة',
            'store' => 'إدارة المتجر',
            'sales' => 'المبيعات والطلبات',
            'customers' => 'إدارة العميلات',
            'marketing' => 'التسويق والمحتوى',
            'system' => 'إدارة النظام',
            'settings' => 'الإعدادات',
        ];
        abort_unless(isset($sections[$section]), 404);
        return view('admin.index', ['section' => $section, 'title' => $sections[$section]]);
    }
}
