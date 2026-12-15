<?php
namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;

final class DashboardController extends Controller
{
    public function index(string $section = 'dashboard')
    {
        if ($section === 'settings') return redirect()->route('admin.preview',['section'=>'system']);
        $sections=['dashboard'=>'لوحة القيادة','store'=>'إدارة المتجر','sales'=>'المبيعات والطلبات','customers'=>'إدارة المستخدمين','marketing'=>'التسويق','engagement'=>'تفاعل العميلات','system'=>'إدارة النظام','profile'=>'الملف الشخصي'];
        abort_unless(isset($sections[$section]),404);
        return view('admin.dashboard.index',['section'=>$section,'title'=>$sections[$section]]);
    }
    public function notifications()
    {
        return view('admin.notifications.index',['section'=>'notifications','title'=>'الإشعارات']);
    }
}
