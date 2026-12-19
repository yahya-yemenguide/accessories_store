<?php
namespace App\Http\Controllers\Front\Customer;

use App\Http\Controllers\Controller;
use App\Services\Front\Customer\CustomerOverview;
use Illuminate\Http\Request;

final class AccountController extends Controller
{
    public function index(Request $request,string $section = 'overview')
    {
        abort_unless(in_array($section,['overview','profile','orders','favorites','chat','settings'],true),404);
        $data=['section'=>$section];
        if($section==='overview')$data['overview']=app(CustomerOverview::class)->data($request);
        return response()->view('front.customer.index',$data)->header('Cache-Control','private, no-store')->header('X-DK-Private','1');
    }
    public function notifications() { return view('front.notifications.index'); }
}
