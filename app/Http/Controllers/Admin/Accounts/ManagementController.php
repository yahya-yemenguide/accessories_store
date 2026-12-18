<?php
namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\Admin\Accounts\EmployeeInvitation;
use App\Services\Admin\Accounts\{AccountManager,EmployeeFieldValidator};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Mail,Log,RateLimiter};
use Illuminate\Support\Str;


final class ManagementController extends Controller
{
    public function __construct(private AccountManager $m) {}

    private function filters(Request $r): array
    {
        return $r->validate(['q'=>'nullable|string|max:150','page'=>'nullable|integer|min:1|max:100000',
            'status'=>'nullable|string|max:30','sort'=>'nullable|in:new,name,orders,spend','role'=>'nullable|integer|min:1',
            'type'=>'nullable|string|max:100','result'=>'nullable|in:success,failed,denied',
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from']);
    }
    private function page($q,callable $map): array
    {
        $p=$q->paginate(8);
        return ['items'=>$p->getCollection()->map($map)->values()->all(),'page'=>$p->currentPage(),'pages'=>$p->lastPage(),'total'=>$p->total()];
    }
    private function roleRow(object $r,User $actor,bool $manage): array
    {
        return ['id'=>(int)$r->id,'name'=>$r->code==='owner'?'الأدمن':$r->name,'code'=>$r->code,'description'=>$r->description,
            'active'=>(int)$r->status_id===$this->m->stateId('roles','active'),'system'=>$this->m->protectedRole($r),
            'employee_count'=>(int)($r->employee_count??0),'permissions'=>DB::table('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')->where('rp.role_id',$r->id)->whereNotIn('p.code',\App\Services\Admin\Auth\AdminAccess::RETIRED_PERMISSIONS)->pluck('rp.permission_id')->map(fn($x)=>(int)$x)->all(),
            'editable'=>$manage&&$this->m->canManageRole($actor,$r)];
    }

    public function roles(Request $r)
    {
        $actor=$r->user();$this->m->require($actor,'roles.view');$f=$this->filters($r);
        $manage=in_array('roles.manage',$this->m->access->permissions($actor),true);
        $active=$this->m->stateId('roles','active');
        $q=$this->m->visibleRoles(DB::table('roles as r'),'r')->select('r.*')->selectSub(DB::table('users')->selectRaw('count(*)')->whereColumn('role_id','r.id')->whereNull('deleted_at'),'employee_count');
        if(!empty($f['q']))$q->where(function($b)use($f){$term=trim($f['q']);$b->where('r.name','like','%'.$term.'%')->orWhere('r.description','like','%'.$term.'%');if(mb_stripos('الأدمن الادمن admin',$term)!==false)$b->orWhere('r.code','owner');});
        if(in_array($f['status']??'',['active','inactive'],true))$q->where('r.status_id',$f['status']==='active'?'=':'!=',$active);
        $q->orderByDesc('r.is_system')->orderBy('r.name')->orderBy('r.id');
        $perms=DB::table('permissions')->where('is_active',true)->whereNotIn('code',\App\Services\Admin\Auth\AdminAccess::RETIRED_PERMISSIONS)->orderBy('module')->orderBy('code')->get(['id','code','module','name']);
        $allowed=$this->m->access->permissions($actor);$owner=$this->m->owner($actor);
        return response()->json($this->page($q,fn($x)=>$this->roleRow($x,$actor,$manage))+[
            'manage'=>$manage,'permissions'=>$perms->map(fn($p)=>['id'=>(int)$p->id,'code'=>$p->code,'module'=>$p->module,'name'=>$p->name,
                'grantable'=>$owner||(in_array($p->code,$allowed,true)&&!in_array($p->code,['roles.manage','employees.manage','employees.create','employees.edit','employees.status'],true))])->all(),
            'metrics'=>[$this->m->visibleRoles(DB::table('roles'))->count(),$this->m->visibleRoles(DB::table('roles'))->where('status_id',$active)->count(),$this->m->visibleRoles(DB::table('roles'))->where('status_id','!=',$active)->count(),$perms->count()],
        ]);
    }

    public function saveRole(Request $r,?int $id=null)
    {
        $this->m->require($r->user(),'roles.view','roles.manage');
        $data=$r->validate(['name'=>'required|string|max:100','description'=>'nullable|string|max:500','active'=>'required|boolean','permissions'=>'required|array|min:1|max:300','permissions.*'=>'required|integer|distinct|min:1']);
        $name=trim($data['name']);if($name==='')$this->m->field('name','أدخل اسم الدور.');
        if(in_array(mb_strtolower($name),['الأدمن','الادمن','أدمن','ادمن','admin'],true))$this->m->field('name','اسم الأدمن محجوز للدور الأساسي المحمي.');
        $result=$this->m->write($r,'roles.view','roles.manage',function($actor)use($r,$id,$data,$name){
            $role=$id===null?null:$this->m->role($id);
            if($role){abort_unless($this->m->visibleRoles(DB::table('roles'))->where('id',$id)->exists(),404);$this->m->assertRole($actor,$role);}
            $ids=$this->m->permissionsForRole($actor,$data['permissions']);
            $q=DB::table('roles')->where('name',$name);if($id!==null)$q->where('id','!=',$id);
            if(($id!==null&&$q->exists())||$this->m->visibleRoles(clone $q)->exists())$this->m->field('name','يوجد دور بهذا الاسم.');
            // Only reuse an unused legacy starter with the same name; it is not a real assigned role.
            $placeholder=$id===null?$q->lockForUpdate()->first():null;
            $status=$this->m->stateId('roles',$data['active']?'active':'inactive');
            $old=$role?['name'=>$role->name,'status_id'=>(int)$role->status_id,'permissions'=>$this->m->roleCodes((int)$role->id)]:[];
            $values=['name'=>$name,'description'=>$data['description']??null,'status_id'=>$status,'updated_at'=>now()];
            $rid=$role?(int)$role->id:($placeholder?(int)$placeholder->id:(int)DB::table('roles')->insertGetId($values+['code'=>'custom_'.Str::lower(Str::random(20)),'is_system'=>false,'created_at'=>now()]));
            if($placeholder)DB::table('roles')->where('id',$rid)->update($values+['code'=>'custom_'.Str::lower(Str::random(20))]);
            if($role)DB::table('roles')->where('id',$rid)->update($values);
            $this->m->syncPermissions($rid,$ids,$actor->id);
            $new=['name'=>$name,'status_id'=>$status,'permissions'=>$this->m->roleCodes($rid)];
            if($role&&($old['status_id']!==$status||array_diff($old['permissions'],$new['permissions'])||array_diff($new['permissions'],$old['permissions'])))$this->m->revokeRole($rid);
            $this->m->audit($r,$actor,$role?'role.updated':'role.created','roles',$rid,$role?'تعديل دور وصلاحيات':'إنشاء دور',$old,$new);
            return ['message'=>'تم حفظ الدور.','id'=>$rid];
        });
        return response()->json($result);
    }

    public function roleState(Request $r,int $id)
    {
        $this->m->require($r->user(),'roles.view','roles.manage');$d=$r->validate(['active'=>'required|boolean']);
        return response()->json($this->m->write($r,'roles.view','roles.manage',function($actor)use($r,$id,$d){
            $role=$this->m->role($id);abort_unless($this->m->visibleRoles(DB::table('roles'))->where('id',$id)->exists(),404);$this->m->assertRole($actor,$role);
            $state=$this->m->stateId('roles',$d['active']?'active':'inactive');
            if((int)$role->status_id!==$state){
                DB::table('roles')->where('id',$id)->update(['status_id'=>$state,'updated_at'=>now()]);
                $this->m->revokeRole($id);
                $this->m->audit($r,$actor,'role.status','roles',$id,'تغيير حالة الدور',['status_id'=>$role->status_id],['status_id'=>$state]);
            }
            return ['message'=>'تم تحديث حالة الدور.'];
        }));
    }

    public function deleteRole(Request $r,int $id)
    {
        $this->m->require($r->user(),'roles.view','roles.manage');
        return response()->json($this->m->write($r,'roles.view','roles.manage',function($actor)use($r,$id){
            $role=$this->m->role($id);abort_unless($this->m->visibleRoles(DB::table('roles'))->where('id',$id)->exists(),404);$this->m->assertRole($actor,$role);
            if(DB::table('users')->where('role_id',$id)->exists())$this->m->field('role','لا يمكن حذف دور مرتبط بحساب. غيّر الدور للحسابات أولًا أو أوقف الدور.');
            $this->m->audit($r,$actor,'role.deleted','roles',$id,'حذف دور غير مستخدم',['name'=>$role->name,'permissions'=>$this->m->roleCodes($id)]);
            DB::table('roles')->where('id',$id)->delete();
            return ['message'=>'تم حذف الدور.'];
        }));
    }

    private function userRow(object $u,User $actor,bool $manage,bool $employee): array
    {
        $state=$u->state_code??'unknown';
        $row=['id'=>(int)$u->id,'name'=>$u->name,'email'=>$u->email,'phone'=>$u->phone,'state'=>$state,'verified'=>$u->email_verified_at!==null,
              'created_at'=>$u->created_at,'last_login_at'=>$u->last_login_at,'reason'=>$u->suspension_reason,
              'editable'=>$manage&&($employee?$this->m->canManageEmployee($actor,$u):true)];
        if($employee)$row+=['username'=>$u->username,'role_id'=>(int)$u->role_id,'role'=>$u->role_code==='owner'?'الأدمن':$u->role_name,'role_active'=>(int)$u->role_status===$this->m->stateId('roles','active'),
            'first'=>$u->first_name,'last'=>$u->last_name,'hire_date'=>$u->hire_date,'number'=>$u->employee_number,'system'=>$u->account_type==='admin'||$u->role_code==='owner',
            'must_change'=>(bool)$u->must_change_password,'permission_count'=>DB::table('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')->where('rp.role_id',$u->role_id)->where('p.is_active',true)->count()];
        else $row+=['phone_alt'=>$u->phone_alt,'orders_count'=>isset($u->orders_count)?(int)$u->orders_count:null,
            'completed_count'=>isset($u->completed_count)?(int)$u->completed_count:null,
            'net_spend'=>isset($u->net_spend)?(string)$u->net_spend:null,
            'mixed_currency'=>(bool)($u->mixed_currency??false)];
        return $row;
    }
    private function users(Request $r,bool $employee)
    {
        $actor=$r->user();$part=$employee?'employees':'customers';$this->m->require($actor,$part.'.view');
        $f=$this->filters($r);$perms=$this->m->access->permissions($actor);$canCreate=$employee&&$this->m->permits($perms,'employees.create');$canEdit=$employee&&$this->m->permits($perms,'employees.edit');$canStatus=$this->m->permits($perms,$part.'.status');$manage=$canCreate||$canEdit||$canStatus;
        $base=DB::table('users as u')->whereNull('u.deleted_at')->whereIn('u.account_type',$employee?['employee','admin']:['customer']);
        if(!$employee)$base->whereNull('u.role_id');
        $q=(clone $base)->leftJoin('statuses as s','s.id','=','u.status_id')->select('u.*','s.code as state_code');
        if($employee)$q->leftJoin('roles as r','r.id','=','u.role_id')->addSelect('r.name as role_name','r.code as role_code','r.status_id as role_status');
        $orders=!$employee&&in_array('customers.orders',$perms,true);$addresses=!$employee&&in_array('customers.addresses',$perms,true);
        if($orders){
            $q->selectSub(DB::table('orders')->selectRaw('count(*)')->whereColumn('user_id','u.id'),'orders_count');
            $q->selectSub(DB::table('orders as oc')->join('statuses as os','os.id','=','oc.status_id')
                ->join('status_groups as og','og.id','=','os.group_id')->whereColumn('oc.user_id','u.id')
                ->where('og.code','orders')->where('os.code','delivered')->selectRaw('count(*)'),'completed_count');
            // Net actual paid ledger for delivered orders, less completed refunds, in YER.
            // Do not mix currencies or estimate an exchange rate. Flag mixed-currency history instead.
            $ledger=DB::query()->fromSub($this->purchaseLedger('payments','paid',false)
                ->unionAll($this->purchaseLedger('refunds','completed',true)),'pl')
                ->selectRaw("pl.user_id, SUM(CASE WHEN pl.currency_code='YER' THEN pl.signed_amount ELSE 0 END) AS net_yer, SUM(CASE WHEN pl.currency_code<>'YER' THEN 1 ELSE 0 END) AS foreign_count")
                ->groupBy('pl.user_id');
            $q->leftJoinSub($ledger,'sp','sp.user_id','=','u.id')
                ->selectRaw('CASE WHEN COALESCE(sp.foreign_count,0)>0 THEN NULL ELSE COALESCE(sp.net_yer,0) END AS net_spend')
                ->selectRaw('CASE WHEN COALESCE(sp.foreign_count,0)>0 THEN 1 ELSE 0 END AS mixed_currency');
        }
        if(!empty($f['q']))$q->where(function($b)use($f,$employee){
            $search='%'.$f['q'].'%';$b->where('u.name','like',$search)->orWhere('u.email','like',$search)->orWhere('u.phone','like',$search);
            if($employee)$b->orWhere('u.username','like',$search)->orWhere('u.employee_number','like',$search);
            else $b->orWhere('u.phone_alt','like',$search);
            $digits=strtr(trim($f['q']),['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
            if(ctype_digit($digits))$b->orWhere('u.id',(int)$digits);
        });
        if(in_array($f['status']??'',['active','suspended','pending','archived'],true))$q->where('s.code',$f['status']);
        if($employee&&!empty($f['role']))$q->where('u.role_id',$f['role']);
        if(($f['sort']??'')==='name')$q->orderBy('u.name');
        elseif($orders&&($f['sort']??'')==='orders')$q->orderByDesc('orders_count');
        elseif($orders&&($f['sort']??'')==='spend')$q->orderBy('mixed_currency')->orderByDesc('net_spend');
        else $q->orderByDesc('u.created_at');
        $q->orderByDesc('u.id');
        $active=$this->m->stateId('accounts','active');$suspended=$this->m->stateId('accounts','suspended');
        $metrics=[(clone $base)->count(),(clone $base)->where('u.status_id',$active)->count(),
            (clone $base)->where('u.status_id',$suspended)->count(),$employee?(clone $base)->distinct()->count('u.role_id'):(clone $base)->where('u.created_at','>=',now()->startOfMonth())->count()];
        return response()->json($this->page($q,fn($u)=>$this->userRow($u,$actor,$manage,$employee))+[
            'manage'=>$manage,'create'=>$canCreate,'edit'=>$canEdit,'status'=>$canStatus,'metrics'=>$metrics,'orders'=>$orders,'addresses'=>$addresses,
            'roles'=>$employee?$this->m->visibleRoles(DB::table('roles'))->orderBy('name')->get(['id','name','code','status_id','is_system'])->map(fn($x)=>['id'=>(int)$x->id,'name'=>$x->code==='owner'?'الأدمن':$x->name,'active'=>(int)$x->status_id===$this->m->stateId('roles','active'),'is_system'=>(bool)$x->is_system])->all():[],
            'assignable'=>$employee&&$manage?array_map(function($x){$x['permissions']=DB::table('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')->where('rp.role_id',$x['id'])->where('p.is_active',true)->pluck('p.name')->all();return $x;},$this->m->assignable($actor)):[],
        ]);
    }
    private function purchaseLedger(string $table,string $status,bool $refund)
    {
        return DB::table($table.' as tx')->join('orders as po','po.id','=','tx.order_id')
            ->join('statuses as ts','ts.id','=','tx.status_id')->join('status_groups as tg','tg.id','=','ts.group_id')
            ->join('statuses as os','os.id','=','po.status_id')->join('status_groups as og','og.id','=','os.group_id')
            ->where('tg.code',$table)->where('ts.code',$status)->where('og.code','orders')->where('os.code','delivered')
            ->select('po.user_id','tx.currency_code')->selectRaw(($refund?'-tx.amount':'tx.amount').' as signed_amount');
    }

    public function employees(Request $r){return $this->users($r,true);}
    public function customers(Request $r){return $this->users($r,false);}

    public function validateEmployeeFields(Request $r)
    {
        $actor=$r->user();
        $this->m->require($actor,'employees.view',$r->filled('employee_id')?'employees.edit':'employees.create');
        $d=$r->validate([
            'employee_id'=>'nullable|integer|min:1',
            'fields'=>'required|array:first,last,username,email,phone|min:1|max:5',
            'fields.*'=>'nullable|string|max:255',
        ]);
        $id=isset($d['employee_id'])?(int)$d['employee_id']:null;
        $this->m->require($actor,'employees.view',$id===null?'employees.create':'employees.edit');
        if($id!==null)$this->m->assertEmployee($actor,User::query()->findOrFail($id));
        $results=EmployeeFieldValidator::check($d['fields'],$id);
        return response()->json(['fields'=>$results])->header('Cache-Control','no-store, private');
    }

    public function saveEmployee(Request $r,?int $id=null)
    {
        $cap=$id===null?'employees.create':'employees.edit';$this->m->require($r->user(),'employees.view',$cap);
        $r->merge(EmployeeFieldValidator::normalized($r->only(EmployeeFieldValidator::FIELDS)));
        $d=$r->validate(array_merge(EmployeeFieldValidator::rules(),[
            'hire_date'=>'nullable|date_format:Y-m-d',
            'role_id'=>'required|integer|min:1','notify'=>'nullable|boolean',
            'password'=>$id===null?['bail','nullable','string','min:12','max:72','regex:/[A-Za-z]/','regex:/[0-9]/',function($attribute,$value,$fail){if(strlen($value)>72)$fail('كلمة المرور طويلة جدًا.');}]:['prohibited'],
            'password_confirmation'=>$id===null?['sometimes','same:password']:['prohibited'],
        ]),EmployeeFieldValidator::messages());
        $result=$this->m->write($r,'employees.view',$cap,function($actor)use($r,$id,$d){
            $role=$this->m->assertAssignable($actor,(int)$d['role_id']);
            $u=$id===null?new User():User::query()->lockForUpdate()->findOrFail($id);
            if($id!==null)$this->m->assertEmployee($actor,$u);
            EmployeeFieldValidator::assertAvailable($d,$id);
            $old=$id!==null?['name'=>$u->name,'role_id'=>$u->role_id,'status_id'=>$u->status_id]:[];
            $revoke=$id!==null&&($u->email!==$d['email']||$u->role_id!==(int)$role->id||$u->username!==$d['username']);
            if($id!==null&&$u->email!==$d['email'])$u->email_verified_at=null;
            $u->first_name=trim($d['first']);$u->last_name=trim($d['last']);$u->name=$u->first_name.' '.$u->last_name;
            $u->username=$d['username'];$u->email=$d['email'];$u->phone=$d['phone']??null;
            $u->hire_date=$d['hire_date']??($id===null?now()->toDateString():$u->hire_date);$u->role_id=(int)$role->id;
            $temporary=null;
            if($id===null){
                $temporary=$d['password']??(bin2hex(random_bytes(12)).'A!');
                $u->account_type='employee';$u->status_id=$this->m->stateId('accounts','active');
                $u->password=Hash::make($temporary);$u->must_change_password=true;$u->email_verified_at=null;
                $u->employee_number='EMP-'.strtoupper(Str::random(10));
            }
            $u->save();
            if($revoke)$this->m->revoke($u);
            $this->m->audit($r,$actor,$id===null?'employee.created':'employee.updated','users',$u->id,
                $id===null?'إنشاء حساب موظف':'تعديل بيانات موظف',$old,['name'=>$u->name,'role_id'=>$u->role_id,'status_id'=>$u->status_id]);
            return ['message'=>$id===null?'تم إنشاء حساب الموظف.':'تم تحديث حساب الموظف.','id'=>$u->id,'username'=>$u->username,
                'temporary_password'=>$temporary,'email'=>$u->email,'name'=>$u->name];
        });
        // Always attempt the invitation after committing the employee account.
        // Never roll back a real account or claim delivery if the mail transport fails.
        if($id===null)$result['notice']=$this->sendEmployeeInvitation($result);

        unset($result['email'],$result['name']);
        return response()->json($result)->header('Cache-Control','no-store, private');
    }

    private function sendEmployeeInvitation(array $result): string
    {
        try{
            if(in_array(config('mail.default'),['array','log'],true))throw new \RuntimeException('Mail transport is not configured');
            Mail::to($result['email'])->send(new EmployeeInvitation(
                $result['name'],$result['username'],$result['temporary_password'],route('front.account')
            ));
            return 'sent';
        }catch(\Throwable $e){
            // No password, recipient, message body or mail exception containing credentials in logs.
            Log::warning('Employee invitation delivery failed',[
                'employee_id'=>$result['id'],
                'exception_type'=>get_class($e),
            ]);
            return 'failed';
        }
    }

    public function resendEmployeeInvitation(Request $r,int $id)
    {
        $actor=$r->user();$this->m->require($actor,'employees.view','employees.edit');
        $rate='dar:employee:invitation:'.hash('sha256',$actor->id.'|'.$id);
        abort_if(RateLimiter::tooManyAttempts($rate,3),429,'تم طلب عدة دعوات. حاول بعد عشر دقائق.');
        $result=$this->m->write($r,'employees.view','employees.edit',function($actor)use($r,$id){
            $u=User::query()->lockForUpdate()->findOrFail($id);
            $this->m->assertEmployee($actor,$u);
            $this->m->assertAssignable($actor,(int)$u->role_id);
            abort_unless($u->must_change_password && $u->status_id===$this->m->stateId('accounts','active'),422,
                'إعادة الدعوة متاحة للموظف النشط الذي لم يُكمل تغيير كلمة المرور عند أول دخول فقط.');
            $temporary=bin2hex(random_bytes(16)).'A1!';
            $u->password=Hash::make($temporary);
            // Rotate the temporary credential and invalidate outstanding login proofs/sessions.
            $this->m->revoke($u);
            $this->m->audit($r,$actor,'employee.invitation.renewed','users',$u->id,'تجديد دعوة حساب الموظف');
            return ['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'username'=>$u->username,
                'temporary_password'=>$temporary,'message'=>'تم تجديد بيانات الدخول المؤقتة.'];
        });
        RateLimiter::hit($rate,600);
        $result['notice']=$this->sendEmployeeInvitation($result);
        unset($result['email'],$result['name']);
        return response()->json($result)->header('Cache-Control','private, no-store');
    }

    public function userState(Request $r,string $kind,int $id)
    {
        abort_unless(in_array($kind,['employees','customers'],true),404);$employee=$kind==='employees';
        $this->m->require($r->user(),$kind.'.view',$kind.'.status');
        $d=$r->validate(['active'=>'required|boolean','reason'=>'nullable|string|max:500']);
        return response()->json($this->m->write($r,$kind.'.view',$kind.'.status',function($actor)use($r,$id,$d,$employee){
            $u=User::query()->lockForUpdate()->findOrFail($id);
            if($employee)$this->m->assertEmployee($actor,$u);
            else abort_unless($u->account_type==='customer'&&$u->role_id===null,403,'هذا ليس حساب عميلة.');
            $current=$u->status_id;
            $allowed=array_map(fn($s)=>$this->m->stateId('accounts',$s),['active','suspended','pending']);
            abort_unless(in_array($current,$allowed,true),409,'لا يمكن تعديل حساب مؤرشف بهذه العملية.');
            if($d['active']&&$employee)$this->m->assertAssignable($actor,$u->role_id);
            $next=$this->m->stateId('accounts',$d['active']?(!$employee&&!$u->email_verified_at?'pending':'active'):'suspended');
            if($current!==$next){
                $u->status_id=$next;$u->suspension_reason=$d['active']?null:($d['reason']??null);
                $this->m->revoke($u);
                $this->m->audit($r,$actor,$employee?'employee.status':'customer.status','users',$u->id,'تحديث حالة الحساب',['status_id'=>$current],['status_id'=>$next]);
            }
            return ['message'=>'تم تحديث حالة الحساب.'];
        }));
    }

    public function employeeDetail(Request $r,int $id)
    {
        $this->m->require($r->user(),'employees.view');
        $u=User::query()->whereIn('account_type',['employee','admin'])->findOrFail($id);
        $permissions=DB::table('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')
            ->where('rp.role_id',$u->role_id)->where('p.is_active',true)->orderBy('p.module')->get(['p.code','p.name','p.module']);
        return response()->json(['permissions'=>$permissions]);
    }

    public function customerDetail(Request $r,int $id)
    {
        $actor=$r->user();$this->m->require($actor,'customers.view');
        $u=User::query()->where('account_type','customer')->whereNull('role_id')->findOrFail($id);
        $addresses=null;if(in_array('customers.addresses',$this->m->access->permissions($actor),true))$addresses=DB::table('customer_addresses as ca')->leftJoin('delivery_regions as dr','dr.id','=','ca.region_id')
            ->where('ca.user_id',$u->id)->orderByDesc('ca.is_default')->orderBy('ca.id')
            ->get(['ca.label','ca.country','dr.name as governorate','ca.city','ca.district','ca.street','ca.landmark','ca.building','ca.floor','ca.apartment','ca.notes','ca.is_default']);
        $orders=null;$paging=null;
        if(in_array('customers.orders',$this->m->access->permissions($actor),true)){
            $r->validate(['orders_page'=>'nullable|integer|min:1|max:100000']);
            $p=DB::table('orders as o')->leftJoin('statuses as s','s.id','=','o.status_id')->where('o.user_id',$u->id)
                ->orderByDesc('o.created_at')->orderByDesc('o.id')->paginate(8,
                    ['o.order_number','o.grand_total','o.currency_code','o.created_at','s.name as status','s.code as status_code'],'orders_page');
            $orders=$p->items();$paging=['page'=>$p->currentPage(),'pages'=>$p->lastPage(),'total'=>$p->total()];
        }
        return response()->json(['addresses'=>$addresses,'orders'=>$orders,'orders_paging'=>$paging]);
    }

    // Stored audit codes remain stable; captions are presentation labels, not database edits.
    private const AUDIT_LABELS = [
        'admin.store.category.created'=>'إنشاء قسم',
        'admin.store.category.updated'=>'تعديل قسم',
        'admin.store.product.created'=>'إنشاء منتج',
        'admin.store.product.updated'=>'تعديل منتج',
        'admin.store.inventory.adjusted'=>'تعديل المخزون',
        'admin.store.categories.visibility'=>'تغيير ظهور القسم',
        'admin.store.products.visibility'=>'تغيير ظهور المنتج',
        'admin.store.categories.archived'=>'أرشفة قسم',
        'admin.store.products.archived'=>'أرشفة منتج',
        'admin.sales.advance'=>'تحديث حالة الطلب',
        'admin.sales.cancel'=>'إلغاء الطلب',
        'admin.sales.approve'=>'اعتماد الحوالة',
        'admin.sales.reject'=>'رفض الحوالة',
        'admin.sales.cash'=>'تسجيل التحصيل النقدي',
        'admin.sales.refund'=>'تسجيل الاسترداد',
        'admin.sales.return_step'=>'تحديث المرتجع أو الاستبدال',
        'admin.sales.return_create'=>'تسجيل مرتجع أو استبدال',
        'admin.sales.schedule'=>'تأكيد موعد الطلب',
        'admin.sales.settings'=>'تحديث إعدادات الدفع والتوصيل',
        'auth.login'=>'تسجيل الدخول','auth.logout'=>'تسجيل الخروج',
        'auth.login_otp'=>'التحقق من رمز تسجيل الدخول','auth.login_failed'=>'محاولة تسجيل دخول فاشلة',
        'auth.login_otp_failed'=>'محاولة تحقق غير ناجحة','auth.register'=>'إنشاء حساب',
        'auth.verify'=>'التحقق من البريد الإلكتروني','auth.verify_email'=>'التحقق من البريد الإلكتروني',
        'auth.email_verified'=>'توثيق البريد الإلكتروني','auth.otp'=>'التحقق من الرمز',
        'auth.resend'=>'إعادة إرسال رمز التحقق','auth.resend_otp'=>'إعادة إرسال رمز التحقق',
        'auth.forgot_password'=>'طلب استعادة كلمة المرور','auth.password_reset'=>'إعادة تعيين كلمة المرور',
        'auth.reset_password'=>'إعادة تعيين كلمة المرور','auth.reset_otp'=>'التحقق من رمز استعادة كلمة المرور',
        'auth.first_password'=>'تعيين كلمة المرور عند أول دخول','auth.password_changed'=>'تغيير كلمة المرور','auth.force_password'=>'تعيين كلمة المرور الجديدة',
        'auth.google'=>'تسجيل الدخول بحساب جوجل','auth.google_login'=>'تسجيل الدخول بحساب جوجل',
        'auth.google_link'=>'ربط حساب جوجل','auth.google_register'=>'إنشاء حساب عبر جوجل',
        'auth.owner_setup'=>'تهيئة حساب الأدمن','auth.setup'=>'تهيئة حساب الأدمن',
        'admin.accounts.employee.created'=>'إنشاء حساب موظف',
        'admin.accounts.employee.updated'=>'تعديل بيانات موظف',
        'admin.accounts.employee.status'=>'تغيير حالة موظف',
        'admin.accounts.employee.invitation.renewed'=>'تجديد دعوة حساب موظف',
        'admin.accounts.role.created'=>'إنشاء دور وظيفي',
        'admin.accounts.role.updated'=>'تعديل الدور والصلاحيات',
        'admin.accounts.role.status'=>'تغيير حالة الدور',
        'admin.accounts.role.deleted'=>'حذف دور وظيفي',
        'admin.accounts.customer.status'=>'تغيير حالة عميلة',
        'admin.accounts.profile.updated'=>'تعديل الملف الشخصي',
        'admin.accounts.profile.password'=>'تغيير كلمة المرور',
        'admin.accounts.profile.sessions'=>'إنهاء الجلسات الأخرى',
        'admin.accounts.profile.email'=>'تحديث البريد بعد التحقق',
        'admin.accounts.profile.avatar'=>'تحديث الصورة الشخصية',
        'admin.accounts.profile.avatar_removed'=>'حذف الصورة الشخصية',
    ];

    private function auditLabel(string $code): string
    {
        if(isset(self::AUDIT_LABELS[$code]))return self::AUDIT_LABELS[$code];
        if(str_starts_with($code,'auth.'))return 'عملية أخرى على تسجيل الدخول والحساب';
        if(str_starts_with($code,'admin.accounts.'))return 'عملية أخرى على إدارة الحسابات';
        $modules=['products'=>'المنتجات','categories'=>'الأقسام','orders'=>'الطلبات','cart'=>'السلة',
            'checkout'=>'إتمام الطلب','payments'=>'المدفوعات','invoices'=>'الفواتير','inventory'=>'المخزون',
            'stock'=>'المخزون','shipping'=>'الشحن','returns'=>'الاسترجاع والاستبدال','offers'=>'العروض',
            'reviews'=>'التقييمات','chat'=>'المحادثات','settings'=>'الإعدادات','content'=>'المحتوى',
            'notifications'=>'الإشعارات','addresses'=>'العناوين','customers'=>'العميلات','profile'=>'الملف الشخصي'];
        $actions=['create'=>'إضافة','created'=>'إضافة','add'=>'إضافة','added'=>'إضافة','update'=>'تعديل',
            'updated'=>'تعديل','edit'=>'تعديل','delete'=>'حذف','deleted'=>'حذف','remove'=>'إزالة','removed'=>'إزالة',
            'status'=>'تغيير الحالة','cancel'=>'إلغاء','cancelled'=>'إلغاء','approve'=>'اعتماد','approved'=>'اعتماد',
            'reject'=>'رفض','rejected'=>'رفض','view'=>'عرض','export'=>'تصدير','send'=>'إرسال','sent'=>'إرسال',
            'confirm'=>'تأكيد','confirmed'=>'تأكيد','adjust'=>'تسوية','adjusted'=>'تسوية','publish'=>'نشر','published'=>'نشر'];
        $parts=explode('.',strtolower($code));$action=end($parts);
        foreach($parts as $part)if(isset($modules[$part]))return ($actions[$action]??'عملية مسجلة').' — '.$modules[$part];
        return 'عملية مسجلة في النظام';
    }

    // A user can be the actor, the affected account, or both. The OR counts an event once.
    private function auditForAccount($query,$id,bool $column=false)
    {
        return $query->where(function($b)use($id,$column){
            if($column)$b->whereColumn('a.actor_id',$id);
            else $b->where('a.actor_id',$id);
            $b->orWhere(function($t)use($id,$column){
                $t->whereIn('a.entity_type',['users','user','account']);
                if($column)$t->whereColumn('a.entity_id',$id);
                else $t->where('a.entity_id',$id);
            });
        });
    }

    private function auditWithoutAccount($query)
    {
        // Keep genuine anonymous attempts and old events whose linked accounts no longer exist.
        return $query->whereNotExists(fn($b)=>$b->selectRaw('1')->from('users as aa')->whereColumn('aa.id','a.actor_id'))
            ->whereNotExists(fn($b)=>$b->selectRaw('1')->from('users as ab')->whereColumn('ab.id','a.entity_id')->whereIn('a.entity_type',['users','user','account']));
    }

    private function auditMetrics($base): array
    {
        return [(clone $base)->count(),(clone $base)->where('a.created_at','>=',now()->startOfDay())->count(),
            (clone $base)->where('a.result','success')->count(),(clone $base)->where('a.result','!=','success')->count()];
    }

    private function auditAccounts(Request $r,array $f,array $scope)
    {
        $base=DB::table('audit_logs as a');
        $related=$this->auditForAccount(clone $base,'au.id',true);
        $q=DB::table('users as au')->leftJoin('roles as ar','ar.id','=','au.role_id')
            ->where(fn($b)=>$b->whereNull('au.deleted_at')->orWhereExists((clone $related)->selectRaw('1')))
            ->select('au.id','au.name','au.account_type','au.deleted_at','ar.code as role_code','ar.name as role_name')
            ->selectSub((clone $related)->selectRaw('count(*)'),'operations_count');
        if(!empty($scope['kind']))$q->where('au.account_type',$scope['kind']);
        if(!empty($f['q'])){
            $term=trim($f['q']);$digits=strtr($term,['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
            $q->where(function($b)use($term,$digits){
                $b->where('au.name','like','%'.$term.'%')->orWhere('ar.name','like','%'.$term.'%');
                if(mb_stripos('الأدمن الادمن admin',$term)!==false)$b->orWhere('au.account_type','admin');
                if(ctype_digit($digits))$b->orWhere('au.id',(int)$digits);
            });
        }
        $q->orderByRaw("CASE WHEN au.account_type = 'admin' THEN 0 WHEN au.account_type = 'employee' THEN 1 ELSE 2 END")->orderBy('au.name')->orderBy('au.id');
        return response()->json($this->page($q,fn($u)=>[
            'id'=>(int)$u->id,'name'=>$u->name,'kind'=>$u->account_type,
            'role'=>$u->account_type==='admin'?'الأدمن':($u->role_name??($u->account_type==='customer'?'عميلة':'موظف')),
            'deleted'=>$u->deleted_at!==null,'operations_count'=>(int)$u->operations_count,
        ])+['metrics'=>$this->auditMetrics($base),'unassigned_count'=>$this->auditWithoutAccount(clone $base)->count()]);
    }

    public function audit(Request $r)
    {
        $this->m->require($r->user(),'audit.view');$f=$this->filters($r);
        $scope=$r->validate(['view'=>'nullable|in:accounts','kind'=>'nullable|in:admin,employee,customer','account'=>['nullable','string','regex:/^(?:unassigned|[1-9][0-9]{0,17})$/D']]);
        if(($scope['view']??'')==='accounts')return $this->auditAccounts($r,$f,$scope);
        $global=DB::table('audit_logs as a');$base=clone $global;
        $account=$scope['account']??null;
        if($account==='unassigned')$this->auditWithoutAccount($base);
        elseif($account!==null){
            abort_unless(DB::table('users')->where('id',(int)$account)->exists(),404,'الحساب غير موجود.');
            $this->auditForAccount($base,(int)$account);
        }
        $accountTotal=(clone $base)->count();
        $codes=(clone $base)->distinct()->orderBy('a.action_code')->pluck('a.action_code')->all();
        $q=(clone $base)->leftJoin('users as u','u.id','=','a.actor_id')
            ->leftJoin('users as subject',function($j){$j->on('subject.id','=','a.entity_id')->whereIn('a.entity_type',['users','user','account']);})
            ->leftJoin('roles as role_subject',function($j){$j->on('role_subject.id','=','a.entity_id')->whereIn('a.entity_type',['roles','role']);})
            ->select('a.id','a.actor_id','a.action_code','a.entity_type','a.entity_id','a.description','a.result','a.created_at','u.name as actor','subject.name as subject_name','role_subject.name as role_subject_name','a.old_values','a.new_values');
        if(!empty($f['q'])){
            $term=trim($f['q']);$match=array_values(array_filter($codes,fn($c)=>mb_stripos($this->auditLabel($c),$term)!==false));
            $q->where(function($b)use($term,$match){
                $search='%'.$term.'%';
                $b->where('a.description','like',$search)->orWhere('a.action_code','like',$search)->orWhere('u.name','like',$search)->orWhere('subject.name','like',$search)->orWhere('role_subject.name','like',$search);
                if($match)$b->orWhereIn('a.action_code',$match);
                $digits=strtr($term,['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
                if(ctype_digit($digits))$b->orWhere('a.entity_id',(int)$digits)->orWhere('a.id',(int)$digits);
            });
        }
        if(!empty($f['type']))$q->where('a.action_code',$f['type']);
        if(($f['result']??'')==='failed')$q->where('a.result','!=','success');
        elseif(!empty($f['result']))$q->where('a.result',$f['result']);
        if(!empty($f['from']))$q->where('a.created_at','>=',$f['from'].' 00:00:00');
        if(!empty($f['to']))$q->where('a.created_at','<=',$f['to'].' 23:59:59');
        $q->orderByDesc('a.id');
        return response()->json($this->page($q,function($x)use($account){
            // Never return authentication payloads or credentials. Only known administrative fields.
            $own=str_starts_with($x->action_code,'admin.accounts.');
            $snapshot=function($raw)use($own){
                $data=$own?json_decode($raw??'null',true):null;
                if(!is_array($data))return null;
                $data=array_intersect_key($data,array_flip(['name','description','role_id','status_id','permissions']));
                if(isset($data['role_id'])){$role=DB::table('roles')->where('id',$data['role_id'])->first(['name','code']);$data['role_name']=$role?($role->code==='owner'?'الأدمن':$role->name):null;}
                if(isset($data['status_id']))$data['status_code']=DB::table('statuses')->where('id',$data['status_id'])->value('code');
                return $data;
            };
            $x->old_values=$snapshot($x->old_values);
            $x->new_values=$snapshot($x->new_values);
            $x->label=$this->auditLabel($x->action_code);
            $x->entity_name=$x->new_values['name']??$x->old_values['name']??$x->subject_name??$x->role_subject_name;
            if(!$x->entity_name&&str_starts_with($x->action_code,'auth.'))$x->entity_name=$x->actor;
            $x->relation=$account===null||$account==='unassigned'?null:((int)$x->actor_id===(int)$account?'performed':'affected');
            unset($x->actor_id,$x->subject_name,$x->role_subject_name,$x->description);
            return $x;
        })+['types'=>array_map(fn($code)=>['code'=>$code,'label'=>$this->auditLabel($code)],$codes),
            'metrics'=>$this->auditMetrics($global),'account_total'=>$accountTotal]);
    }
}


