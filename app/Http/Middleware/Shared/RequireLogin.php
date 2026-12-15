<?php
namespace App\Http\Middleware\Shared;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** One guest redirect policy, with server-generated intended destinations. */
final class RequireLogin
{
    public function guest(Request $r, string $area, string $section): Response
    {
        if ($r->isMethod('GET') && !$r->expectsJson()) $r->session()->put('dar.login.intended',['area'=>$area,'section'=>$section]);
        return $r->expectsJson() ? response()->json(['message'=>'يلزم تسجيل الدخول.'],401) : redirect()->route('front.account');
    }
}
