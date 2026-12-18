<?php
namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Auth\AccountService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Mail,Log,Storage};
use Illuminate\Support\Str;

final class ProfileController extends Controller
{
    public function __construct(private AccountManager $m,private AccountService $accounts) {}
    private function avatarPath(?string $p): bool
    {
        return is_string($p)&&preg_match('/\Aadmin-avatars\/[a-f0-9]{40}\.(jpg|png|webp)\z/D',$p)===1;
    }
    private function presentation(User $u): array
    {
        return ['name'=>$u->name,'email'=>$u->email,'phone'=>$u->phone,'verified'=>$u->email_verified_at!==null,
            'last_login_at'=>$u->last_login_at?->toIso8601String(),'avatar'=>$this->avatarPath($u->avatar)?route('admin.management.avatar',['v'=>sha1($u->avatar)]):null,
            'role'=>$this->m->owner($u)?'الأدمن':DB::table('roles')->where('id',$u->role_id)->value('name')];
    }
    public function show(Request $r){return response()->json($this->presentation($r->user()));}
    public function update(Request $r)
    {
        $d=$r->validate(['name'=>'required|string|max:60','phone'=>'nullable|string|max:40|regex:/^[+0-9 ()-]+$/']);
        if(trim($d['name'])==='')$this->m->field('name','أدخل الاسم.');
        $u=$this->m->write($r,null,null,function($actor)use($r,$d){
            $old=['name'=>$actor->name];$actor->name=trim($d['name']);$actor->phone=$d['phone']??null;$actor->save();
            $this->m->audit($r,$actor,'profile.updated','users',$actor->id,'تعديل الملف الشخصي',$old,['name'=>$actor->name]);
            return $actor;
        });
        return response()->json($this->presentation($u)+['message'=>'تم حفظ البيانات.']);
    }
    private function current(Request $r): array
    {
        $d=$r->validate(['current_password'=>'required|string|max:72']);
        $this->accounts->throttle('dar:profile:proof:'.$r->user()->id,15,300,'محاولات كثيرة، حاول لاحقًا.');
        return $d;
    }
    private function rotate(Request $r,User $u): void
    {
        $this->m->updateCurrentSession($r,$u);
    }
    public function password(Request $r)
    {
        $proof=$this->current($r);
        $d=$this->accounts->newPassword($r,12);
        $u=$this->m->write($r,null,null,function($actor)use($r,$proof,$d){
            $this->m->checkCurrent($actor,$proof['current_password']);
            if($this->accounts->checkPassword($actor,$d['password']))$this->m->field('password','اختر كلمة مرور مختلفة.');
            $this->accounts->changePassword($actor,$d['password']);
            $this->m->audit($r,$actor,'profile.password','users',$actor->id,'تغيير كلمة المرور');
            return $actor;
        });
        $this->rotate($r,$u);
        return response()->json(['message'=>'تم تغيير كلمة المرور وإنهاء الجلسات الأخرى.','csrf_token'=>$r->session()->token()]);
    }
    public function sessions(Request $r)
    {
        $proof=$this->current($r);
        $u=$this->m->write($r,null,null,function($actor)use($r,$proof){
            $this->m->checkCurrent($actor,$proof['current_password']);$this->m->revoke($actor);
            $this->m->audit($r,$actor,'profile.sessions','users',$actor->id,'إنهاء الجلسات الأخرى');
            return $actor;
        });
        $this->rotate($r,$u);
        return response()->json(['message'=>'تم إبطال الجلسات الأخرى؛ ستحتاج تسجيل الدخول مجددًا.','csrf_token'=>$r->session()->token()]);
    }
    private function digest(int $uid,string $email,string $nonce,string $code): string
    {
        return hash_hmac('sha256',implode('|',[$uid,$email,$nonce,$code]),(string)config('app.key'));
    }
    private function emailAvailable(string $email,int $id): void
    {
        if(DB::table('users')->whereRaw('LOWER(email) = ?',[$email])->where('id','!=',$id)->exists())$this->m->field('email','هذا البريد مستخدم بالفعل.');
    }
    public function emailStart(Request $r)
    {
        $proof=$this->current($r);
        $d=$r->validate(['email'=>'required|email|max:255']);$email=mb_strtolower(trim($d['email']));
        $this->accounts->throttle('dar:profile:email:user:'.$r->user()->id,5,900,'تم إرسال عدة رموز، حاول لاحقًا.');
        $this->accounts->throttle('dar:profile:email:ip:'.hash('sha256',(string)$r->ip()),20,900,'تم إرسال عدة رموز، حاول لاحقًا.');
        $actor=$r->user();$this->m->checkCurrent($actor,$proof['current_password']);
        if($email===mb_strtolower($actor->email))$this->m->field('email','أدخل بريدًا مختلفًا.');
        $this->emailAvailable($email,$actor->id);
        $code=(string)random_int(100000,999999);$nonce=bin2hex(random_bytes(24));
        try{
            if(in_array(config('mail.default'),['array','log'],true))throw new \RuntimeException('Mail not configured');
            Mail::raw("رمز التحقق من البريد الجديد في ".(\App\Services\Shared\System\StoreIdentity::current()['name']).": ".$code."\nصالح لمدة خمس دقائق. لا تشارك الرمز مع أحد.",fn($m)=>$m->from(config('mail.from.address'),\App\Services\Shared\System\StoreIdentity::current()['name'])->to($email)->subject('تأكيد تغيير البريد الإلكتروني'));
        }catch(\Throwable $e){Log::warning('Profile email delivery failed');abort(503,'تعذر إرسال الرمز، تحقق من إعدادات البريد.');}
        $r->session()->put('dar.profile.email',['uid'=>$actor->id,'email'=>$email,'nonce'=>$nonce,'hash'=>$this->digest($actor->id,$email,$nonce,$code),
            'fingerprint'=>$this->m->status->fingerprint($actor),'expires'=>now()->timestamp+300,'attempts'=>0]);
        return response()->json(['message'=>'تم إرسال الرمز إلى البريد الجديد.','expires_in'=>300]);
    }
    public function emailVerify(Request $r)
    {
        $d=$r->validate(['code'=>'required|digits:6']);$p=$r->session()->get('dar.profile.email');$actor=$r->user();
        if(!is_array($p)||$p['uid']!==$actor->id||$p['expires']<=now()->timestamp||$p['attempts']>=5||
            !hash_equals($p['fingerprint'],$this->m->status->fingerprint($actor))){
            $r->session()->forget('dar.profile.email');$this->m->field('code','انتهت صلاحية العملية. اطلب رمزًا جديدًا.');
        }
        $p['attempts']++;$r->session()->put('dar.profile.email',$p);
        if(!hash_equals($p['hash'],$this->digest($p['uid'],$p['email'],$p['nonce'],(string)$d['code'])))$this->m->field('code','رمز التحقق غير صحيح.');
        $u=$this->m->write($r,null,null,function($actor)use($r,$p){
            abort_unless(hash_equals($p['fingerprint'],$this->m->status->fingerprint($actor)),409,'تغير الحساب. ابدأ من جديد.');
            $this->emailAvailable($p['email'],$actor->id);
            $actor->email=$p['email'];$actor->email_verified_at=now();$this->m->revoke($actor);
            $this->m->audit($r,$actor,'profile.email','users',$actor->id,'تحديث البريد بعد التحقق');
            return $actor;
        });
        $this->rotate($r,$u);
        return response()->json($this->presentation($u)+['message'=>'تم توثيق البريد الجديد وحفظه.','csrf_token'=>$r->session()->token()]);
    }
    public function avatar(Request $r)
    {
        $p=$r->user()->avatar;$disk=Storage::disk('local');
        abort_unless($this->avatarPath($p)&&$disk->exists($p),404);
        $ext=pathinfo($p,PATHINFO_EXTENSION);
        return response()->file($disk->path($p),['Content-Type'=>['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$ext],
            'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
    public function avatarUpdate(Request $r)
    {
        $r->validate(['photo'=>['required','file','image','mimes:jpg,jpeg,png,webp','max:1024','dimensions:min_width=32,min_height=32,max_width=2400,max_height=2400']]);
        $file=$r->file('photo');$ext=match($file->getMimeType()){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>null};
        abort_unless($ext,422,'صيغة الصورة غير صالحة.');
        $disk=Storage::disk('local');$path=$disk->putFileAs('admin-avatars',$file,bin2hex(random_bytes(20)).'.'.$ext);
        abort_unless($path,503,'تعذر حفظ الصورة.');
        try{
            [$u,$old]=$this->m->write($r,null,null,function($actor)use($r,$path){
                $old=$actor->avatar;$actor->avatar=$path;$actor->save();$this->m->audit($r,$actor,'profile.avatar','users',$actor->id,'تحديث الصورة الشخصية');
                return [$actor,$old];
            });
        }catch(\Throwable $e){$disk->delete($path);throw $e;}
        if($this->avatarPath($old))$disk->delete($old);
        return response()->json($this->presentation($u)+['message'=>'تم تحديث الصورة.']);
    }
    public function avatarRemove(Request $r)
    {
        [$u,$old]=$this->m->write($r,null,null,function($actor)use($r){
            $old=$actor->avatar;$actor->avatar=null;$actor->save();$this->m->audit($r,$actor,'profile.avatar_removed','users',$actor->id,'حذف الصورة الشخصية');return [$actor,$old];
        });
        if($this->avatarPath($old))Storage::disk('local')->delete($old);
        return response()->json($this->presentation($u)+['message'=>'تم حذف الصورة.']);
    }
}
