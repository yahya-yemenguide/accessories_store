<?php
namespace App\Http\Middleware\Shared;
use App\Services\Shared\Auth\AccountAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DarSession
{
    public function __construct(private AccountAccess $access) {}
    public function handle(Request $request,Closure $next): Response
    {
        $u=$request->user(); $hadUser=$u!==null;
        if($u && (!$this->access->active($u)||$u->must_change_password||!$u->email_verified_at||!hash_equals($this->access->fingerprint($u),(string)$request->session()->get('dar.login.fingerprint','')))) {
            Auth::guard()->logoutCurrentDevice(); $request->session()->invalidate(); $request->session()->regenerateToken();
        }
        $response=$next($request);
        // Every authenticated page and every authentication route must stay out of PWA caches.
        if($hadUser||$request->user()||$request->routeIs('front.account','auth.*','admin.*','front.customer.*','front.notifications','front.checkout','front.order.success')) {
            $response->headers->set('Cache-Control','private, no-store, max-age=0');
            $response->headers->set('X-DK-Private','1');
            $response->headers->remove('X-DK-Offline-Preview');
        }
        return $response;
    }
}
