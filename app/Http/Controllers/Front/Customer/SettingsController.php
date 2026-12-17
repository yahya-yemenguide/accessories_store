<?php
namespace App\Http\Controllers\Front\Customer;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\Auth\AccountAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash,Mail};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SettingsController extends Controller
{
    private function verifyPassword(Request $r):void
    {
        if(!Hash::check((string)$r->input('current'),$r->user()->getAuthPassword()))throw ValidationException::withMessages(['current'=>'كلمة المرور الحالية غير صحيحة.']);
    }
    private function fingerprint(User $u):string { return hash('sha256',$u->getAuthPassword()); }
    public function password(Request $r)
    {
        $r->validate(['current'=>'required|string','next'=>'required|string|min:8|max:72|different:current','repeat'=>'required|same:next']);
        $u=DB::transaction(function()use($r){
            $u=User::query()->lockForUpdate()->findOrFail($r->user()->id);
            if(!Hash::check((string)$r->input('current'),$u->getAuthPassword()))throw ValidationException::withMessages(['current'=>'كلمة المرور الحالية غير صحيحة.']);
            $u->password=Hash::make($r->input('next'));$u->setRememberToken(Str::random(60));$u->save();return $u;
        });
        $r->session()->forget('dar.customer.email_change');
        $this->refreshSession($r,$u);
        return ['message'=>'تم تغيير كلمة المرور.','csrf'=>$r->session()->token()];
    }
    public function emailStart(Request $r)
    {
        $r->validate(['current'=>'required|string','email'=>'required|email:rfc|max:120|unique:users,email']);
        $this->verifyPassword($r);
        $email=Str::lower(trim($r->input('email')));
        $code=(string)random_int(100000,999999);
        $r->session()->forget('dar.customer.email_change');
        try{Mail::raw("رمز تأكيد تغيير بريدك الإلكتروني في دار الكردي: ".$code."\nصالح لمدة دقيقتين. لا تشارك الرمز مع أي شخص.",fn($m)=>$m->to($email)->subject('تأكيد البريد الإلكتروني'));}catch(\Throwable $e){report($e);abort(503,'تعذر إرسال رمز التحقق. حاولي لاحقًا.');}
        $r->session()->put('dar.customer.email_change',['id'=>$r->user()->id,'email'=>$email,'hash'=>Hash::make($code),'expires'=>now()->addMinutes(2)->timestamp,'attempts'=>0,'password'=>$this->fingerprint($r->user())]);
        return ['message'=>'أُرسل الرمز إلى البريد الجديد.','seconds'=>120];
    }
    public function emailConfirm(Request $r)
    {
        $r->validate(['otp'=>'required|digits:6']);
        $key='dar.customer.email_change';$s=$r->session()->get($key);$u=$r->user();
        if(!$s||$s['id']!==$u->id||$s['expires']<now()->timestamp||$s['attempts']>=5||!hash_equals($s['password'],$this->fingerprint($u))){$r->session()->forget($key);abort(422,'انتهت صلاحية الرمز. اطلبي رمزًا جديدًا.');}
        $s['attempts']++;$r->session()->put($key,$s);
        if(!Hash::check((string)$r->input('otp'),$s['hash']))abort(422,'رمز التحقق غير صحيح.');
        $u=DB::transaction(function()use($u,$s){
            $locked=User::query()->lockForUpdate()->findOrFail($u->id);
            if(!hash_equals($s['password'],$this->fingerprint($locked)))abort(422,'تغيّرت بيانات الحساب، اطلبي رمزًا جديدًا.');
            if(DB::table('users')->where('email',$s['email'])->exists())abort(422,'البريد مستخدم مسبقًا.');
            $locked->email=$s['email'];$locked->email_verified_at=now();$locked->setRememberToken(Str::random(60));$locked->save();return $locked;
        });
        $r->session()->forget($key);$this->refreshSession($r,$u);
        return ['message'=>'تم تأكيد البريد الإلكتروني الجديد.','csrf'=>$r->session()->token()];
    }
    private function refreshSession(Request $r,User $u):void
    {
        Auth::guard()->setUser($u);
        $r->session()->regenerate();
        $r->session()->put('dar.login.fingerprint',app(AccountAccess::class)->fingerprint($u));
    }
    public function support(Request $r,SalesRules $rules)
    {
        $d=$r->validate(['subject'=>'required|string|max:255','message'=>'required|string|max:1500','type'=>'required|in:contact,complaint']);
        $u=$r->user();$ref=$rules->reference('MSG');
        DB::table('support_tickets')->insert(['ticket_number'=>$ref,'user_id'=>$u->id,'sender_name'=>$u->name,'sender_email'=>$u->email,'sender_phone'=>$u->phone,'ticket_type'=>$d['type'],'subject'=>$d['subject'],'message'=>$d['message'],'status_id'=>$rules->id('support_tickets','new'),'priority'=>'normal','created_at'=>now(),'updated_at'=>now()]);
        return ['message'=>'تم إرسال رسالتك إلى المتجر.','reference'=>$ref];
    }
}
