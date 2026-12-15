<?php
namespace App\Http\Middleware\Admin;

use App\Http\Middleware\Shared\RequireLogin;
use App\Services\Admin\Auth\AdminAccess;
use App\Services\Shared\Auth\AccountStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireAdminAccount
{
    public function __construct(private AdminAccess $access, private AccountStatus $status, private RequireLogin $login) {}
    public function handle(Request $r, Closure $next): Response
    {
        $section = $r->routeIs('admin.notifications') ? 'notifications' : ($r->route('section') ?? 'dashboard');
        if ($section==='settings') $section='system';
        if (!$r->user()) return $this->login->guest($r,'admin',$section);
        abort_unless($this->status->staff($r->user()),403);
        abort_unless(array_key_exists($section,AdminAccess::SECTIONS),404);
        if ($r->route('section')===null && $r->routeIs('admin.preview')) return redirect()->to($this->access->destination($r->user()));
        abort_unless($this->access->section($r->user(),$section),403);
        return $next($r);
    }
}
