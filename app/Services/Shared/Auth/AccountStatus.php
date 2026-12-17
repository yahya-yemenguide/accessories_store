<?php
namespace App\Services\Shared\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Shared identity and state rules; no page routing or role permissions. */
final class AccountStatus
{
    public function statusId(string $group, string $behavior): ?int
    {
        $id=DB::table('statuses as s')->join('status_groups as g','g.id','=','s.group_id')
            ->where('g.code',$group)->where('g.is_active',true)->where('s.is_active',true)
            ->where('s.behavior_key',$behavior)->where('s.code',$behavior)->value('s.id');
        return $id===null ? null : (int)$id;
    }
    public function staff(User $u): bool { return in_array($u->account_type,['admin','employee'],true); }
    public function active(User $u): bool
    {
        if ($u->trashed() || !$u->status_id || $u->status_id!==$this->statusId('accounts','active')) return false;
        if ($u->account_type==='customer') return $u->role_id===null && $u->email_verified_at!==null;
        if (!$this->staff($u)||!$u->role_id) return false;
        $status=$this->statusId('roles','active');
        return $status!==null && DB::table('roles')->where('id',$u->role_id)->where('status_id',$status)->exists();
    }
    public function fingerprint(User $u): string
    {
        return hash_hmac('sha256',implode('|',[$u->id,$u->getAuthPassword(),$u->email,$u->account_type,$u->role_id,$u->status_id,$u->getRememberToken()]),(string)config('app.key'));
    }
}
