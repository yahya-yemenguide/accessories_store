<?php
namespace App\Http\Middleware\Admin;

use App\Services\Shared\Auth\AccountStatus;
use Closure;
use Illuminate\Http\Request;

final class RequireAccountManagement
{
    public function __construct(private AccountStatus $status) {}
    public function handle(Request $request, Closure $next)
    {
        $user=$request->user();
        abort_unless($user,401,'يلزم تسجيل الدخول.');
        abort_unless($this->status->staff($user) && $this->status->active($user) &&
            $user->email_verified_at && !$user->must_change_password,403,'غير مصرح بهذه العملية.');
        return $next($request);
    }
}
