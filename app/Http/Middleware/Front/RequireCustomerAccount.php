<?php
namespace App\Http\Middleware\Front;

use App\Http\Middleware\Shared\RequireLogin;
use App\Services\Front\Auth\CustomerAccess;
use App\Services\Shared\Auth\AccountAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireCustomerAccount
{
    public function __construct(private CustomerAccess $front, private AccountAccess $access, private RequireLogin $login) {}
    public function handle(Request $r, Closure $next): Response
    {
        $section = match($r->route()?->getName()) {
            'front.notifications'=>'notifications','front.checkout'=>'checkout','front.order.success'=>'success',
            default=>$r->route('section')??'overview',
        };
        if (!$r->user()) return $this->login->guest($r,'customer',$section);
        if ($this->access->staff($r->user())) return redirect()->to($this->access->destination($r->user()));
        abort_unless($this->front->allowed($r->user()),403);
        return $next($r);
    }
}
