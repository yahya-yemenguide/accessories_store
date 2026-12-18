<?php
namespace App\Services\Admin\Accounts;

use App\Models\User;
use App\Services\Admin\Auth\AdminAccess;
use App\Services\Shared\Auth\AccountStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AccountManager
{
    public function __construct(public AdminAccess $access, public AccountStatus $status) {}

    public function permits(array $permissions,string $code): bool
    {
        if(in_array($code,$permissions,true))return true;
        // Preserve existing deliberately granted broad rights without granting them anew.
        $legacy=['employees.create'=>'employees.manage','employees.edit'=>'employees.manage','employees.status'=>'employees.manage','customers.status'=>'customers.manage'];
        return isset($legacy[$code])&&in_array($legacy[$code],$permissions,true);
    }
    public function require(User $actor,string $view,?string $manage=null): void
    {
        $p=$this->access->permissions($actor);
        abort_unless($actor->email_verified_at && in_array($view,$p,true) && (!$manage||$this->permits($p,$manage)),403,'لا تملك الصلاحية المطلوبة.');
    }

    public function owner(User $actor): bool
    {
        return $actor->account_type==='admin' && DB::table('roles')->where('id',$actor->role_id)->where('code','owner')->exists();
    }

    public function stateId(string $group,string $state): int
    {
        $id=$this->status->statusId($group,$state);
        abort_unless($id!==null,503,'بيانات الحالات المرجعية غير مكتملة.');
        return $id;
    }

    public function field(string $key,string $message): never
    {
        throw ValidationException::withMessages([$key=>$message]);
    }

    // All administrative mutations serialize against the durable owner role.
    // Reload and re-authorize the actor after locking, not only at route entry.
    public function write(Request $r,?string $view,?string $manage,callable $work): mixed
    {
        return DB::transaction(function()use($r,$view,$manage,$work){
            $owner=DB::table('roles')->where('code','owner')->lockForUpdate()->first();
            abort_unless($owner,503,'دور الأدمن غير موجود.');
            $actor=User::query()->lockForUpdate()->find($r->user()->id);
            abort_unless($actor && $this->status->staff($actor) && $this->status->active($actor) &&
                !$actor->must_change_password && $actor->email_verified_at &&
                hash_equals($this->status->fingerprint($actor),(string)$r->session()->get('dar.login.fingerprint')),403,'تغيرت جلسة الحساب؛ سجّل الدخول من جديد.');
            if($view)$this->require($actor,$view,$manage);
            return $work($actor);
        },3);
    }

    public function role(int $id): object
    {
        $role=DB::table('roles')->where('id',$id)->first();
        abort_unless($role,404,'الدور غير موجود.');
        return $role;
    }
    public function protectedRole(object $role): bool { return (bool)$role->is_system || $role->code==='owner'; }

    public function roleCodes(int $id): array
    {
        // Include inactive definitions so delegation cannot hide dormant privileges.
        return DB::table('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')
            ->where('rp.role_id',$id)->whereNotIn('p.code',AdminAccess::RETIRED_PERMISSIONS)->pluck('p.code')->all();
    }

    public function grantable(User $actor,array $codes): bool
    {
        if($this->owner($actor))return true;
        $own=$this->access->permissions($actor);
        // A delegated manager may administer strictly lower-privilege roles only.
        return !array_diff($codes,$own) && (bool)array_diff($own,$codes)
            && !array_intersect($codes,['roles.manage','employees.manage','employees.create','employees.edit','employees.status']);
    }

    public function canManageRole(User $actor,object $role): bool
    {
        return !$this->protectedRole($role) && (int)$role->id!==$actor->role_id &&
            $this->grantable($actor,$this->roleCodes((int)$role->id));
    }

    public function assertRole(User $actor,object $role): void
    {
        abort_unless($this->canManageRole($actor,$role),403,'لا يمكن تعديل هذا الدور أو منح صلاحياته.');
    }

    public function permissionsForRole(User $actor,array $ids): array
    {
        $ids=array_values(array_unique(array_map('intval',$ids)));
        $permissions=DB::table('permissions')->whereIn('id',$ids)->where('is_active',true)->whereNotIn('code',AdminAccess::RETIRED_PERMISSIONS)->get(['id','code','module']);
        if($permissions->count()!==count($ids))$this->field('permissions','توجد صلاحية غير متاحة.');
        $codes=$permissions->pluck('code')->all();
        abort_unless($this->grantable($actor,$codes),403,'لا يمكنك منح هذه الصلاحيات.');
        foreach($permissions as $p){
            $view=$p->module.'.view';
            if($p->code!==$view && !in_array($view,$codes,true))$this->field('permissions','أضف صلاحية العرض لكل قسم اخترت إجراءً فيه.');
        }
        return $ids;
    }

    public function syncPermissions(int $roleId,array $ids,int $actorId): void
    {
        DB::table('role_permissions')->where('role_id',$roleId)->whereNotIn('permission_id',$ids)->delete();
        foreach($ids as $id)DB::table('role_permissions')->insertOrIgnore([
            'role_id'=>$roleId,'permission_id'=>$id,'granted_by'=>$actorId,'created_at'=>now(),'updated_at'=>now(),
        ]);
    }

    // Old installations may contain empty starter placeholders. Never delete roles or
    // conceal an assigned, permission-bearing, or explicitly renamed real role.
    public function visibleRoles($query, string $alias = 'roles')
    {
        $defaults = ['sales'=>'مسؤول المبيعات','inventory'=>'مسؤول المخزون','support'=>'خدمة العملاء','marketing'=>'مسؤول التسويق'];
        return $query->where(function($q) use ($defaults,$alias) {
            $q->where($alias.'.is_system', true)
              ->orWhereNotIn($alias.'.code', array_keys($defaults))
              ->orWhereExists(fn($x)=>$x->selectRaw('1')->from('role_permissions')->whereColumn('role_id',$alias.'.id'))
              ->orWhereExists(fn($x)=>$x->selectRaw('1')->from('users')->whereColumn('role_id',$alias.'.id'));
            foreach($defaults as $code=>$name) $q->orWhere(fn($x)=>$x->where($alias.'.code',$code)->where($alias.'.name','!=',$name));
            $q->orWhere(fn($x)=>$x->whereNotNull($alias.'.description')->where($alias.'.description','!=',''));
            $q->orWhere($alias.'.status_id','!=',$this->stateId('roles','active'));
        });
    }

    public function assignable(User $actor): array
    {
        return $this->visibleRoles(DB::table('roles'))->where('status_id',$this->stateId('roles','active'))->orderBy('name')->get()
            ->filter(fn($role)=>$this->canManageRole($actor,$role))
            ->map(fn($role)=>['id'=>(int)$role->id,'name'=>$role->name])->values()->all();
    }

    public function canManageEmployee(User $actor,object $target): bool
    {
        if($target->account_type!=='employee'||(int)$target->id===$actor->id||!$target->role_id)return false;
        $role=DB::table('roles')->where('id',$target->role_id)->first();
        return $role && $this->canManageRole($actor,$role);
    }
    public function assertEmployee(User $actor,User $target): void
    {
        abort_unless($this->canManageEmployee($actor,$target),403,'هذا الحساب محمي أو يتجاوز صلاحياتك.');
    }

    public function assertAssignable(User $actor,int $roleId): object
    {
        $role=$this->role($roleId);
        abort_unless($this->visibleRoles(DB::table('roles'))->where('id',$roleId)->exists(),422,'أنشئ دورًا وظيفيًا أولًا.');
        $this->assertRole($actor,$role);
        if((int)$role->status_id!==$this->stateId('roles','active'))$this->field('role_id','اختر دورًا نشطًا.');
        return $role;
    }

    public function revoke(User $target): void
    {
        $target->setRememberToken(Str::random(60));
        $target->save();
        DB::table('verification_codes')->where('user_id',$target->id)->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
    }

    public function revokeRole(int $roleId): void
    {
        User::query()->where('role_id',$roleId)->where('account_type','employee')->chunkById(100,function($users){
            foreach($users as $user)$this->revoke($user);
        });
    }

    public function audit(Request $r,User $actor,string $action,string $type,int $id,string $description,array $old=[],array $new=[]): void
    {
        // Callers construct field allowlists; credentials, OTP, avatar bytes and hashes never enter the log.
        DB::table('audit_logs')->insert([
            'actor_id'=>$actor->id,'action_code'=>'admin.accounts.'.$action,'entity_type'=>$type,'entity_id'=>$id,
            'description'=>$description,'result'=>'success','old_values'=>$old?json_encode($old,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,
            'new_values'=>$new?json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,
            'ip_address'=>$r->ip(),'user_agent'=>mb_substr((string)$r->userAgent(),0,500),'created_at'=>now(),
        ]);
    }

    public function updateCurrentSession(Request $r,User $actor): void
    {
        $r->session()->forget('dar.profile.email');
        $r->session()->regenerate(true);
        $r->session()->put('dar.login.fingerprint',$this->status->fingerprint($actor));
    }

    public function checkCurrent(User $actor,string $password): void
    {
        $matches=false;
        try{$matches=strlen($password)<=72&&Hash::check($password,$actor->getAuthPassword());}catch(\RuntimeException $e){}
        if(!$matches)$this->field('current_password','كلمة المرور الحالية غير صحيحة.');
    }
}
