<?php
namespace App\Http\Controllers\Front\Customer;

use App\Http\Controllers\Controller;

final class AccountController extends Controller
{
    public function index(string $section = 'profile')
    {
        abort_unless(in_array($section,['profile','orders','favorites','chat','settings'],true),404);
        return view('front.customer.index',['section'=>$section]);
    }
    public function notifications() { return view('front.notifications.index'); }
}
