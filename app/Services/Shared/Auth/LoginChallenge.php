<?php
namespace App\Services\Shared\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pending sign-in state, shared by both account types. */
final class LoginChallenge
{
    public function __construct(private AccountAccess $access) {}
    public function pending(Request $r): ?array
    {
        $p=$r->session()->get('dar.login.pending');
        if (!is_array($p)||($p['deadline']??0)<=time()) { $r->session()->forget('dar.login.pending'); return null; }
        $u=User::find($p['user_id']??null);
        if (!$u||!$this->access->active($u)||!hash_equals($this->access->fingerprint($u),(string)($p['fingerprint']??''))) {
            $r->session()->forget('dar.login.pending'); return null;
        }
        return [$p,$u];
    }
    public function cancel(Request $r): void
    {
        $p=$r->session()->pull('dar.login.pending');
        if (is_array($p)&&isset($p['code_id'])) DB::table('verification_codes')->where('id',$p['code_id'])->where('purpose','login')->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
    }
    public function presentation(array $p,User $u): array
    {
        $parts=explode('@',$u->email,2); $masked=mb_substr($parts[0],0,1).'•••@'.($parts[1]??'');
        return ['stage'=>$p['stage'],'area'=>$this->access->staff($u)?'admin':'front','masked_email'=>$masked,'retry_after'=>max(0,($p['resend_at']??0)-time())];
    }
    public function force(Request $r,User $u): array
    {
        $p=['user_id'=>$u->id,'fingerprint'=>$this->access->fingerprint($u),'stage'=>'force-password','deadline'=>time()+600];
        $r->session()->put('dar.login.pending',$p);
        return $this->presentation($p,$u);
    }
}
