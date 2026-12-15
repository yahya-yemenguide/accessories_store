<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Shared\Auth\{AccountAccess,AccountCodeFlow,LoginChallenge};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
final class RecoveryController extends Controller
{
    public function __construct(private AccountCodeFlow $flow,private AccountAccess $access,private LoginChallenge $challenge){}
    public function start(Request $r)
    {
        abort_if($r->user(),409);$r->merge(['email'=>mb_strtolower(trim((string)$r->input('email')))]);
        $d=$r->validate(['email'=>['required','email','max:255']]);$u=User::whereRaw('LOWER(email) = ?',[$d['email']])->first();
        $eligible=$u&&$u->email_verified_at&&$this->access->active($u);
        $this->challenge->cancel($r);$r->session()->forget(AccountCodeFlow::KEY);$r->session()->migrate(true);
        return response()->json($this->flow->issue($r,['purpose'=>'reset','email'=>$d['email'],'user_id'=>$eligible?$u->id:null,'fingerprint'=>$eligible?$this->access->fingerprint($u):null,'deadline'=>time()+1200],(bool)$eligible));
    }
    public function resend(Request $r)
    {
        abort_if($r->user(),409);$p=$this->flow->pending($r);
        if(!$p||!in_array($p['stage'],['verify','reset-verify'],true))return response()->json(['stage'=>'expired','message'=>'انتهت جلسة التحقق.'],422);
        if(time()<($p['resend_at']??0))return response()->json(['message'=>'انتظر قبل إعادة الإرسال.','retry_after'=>$p['resend_at']-time()],429);
        return response()->json($this->flow->issue($r,$p,$p['purpose']!=='reset'||!empty($p['user_id'])));
    }
    public function verify(Request $r)
    {
        abort_if($r->user(),409);$p=$this->flow->verify($r,'reset-verify');if(empty($p['user_id']))$this->flow->fail('رمز التحقق غير صحيح أو منتهي.');
        unset($p['hash'],$p['nonce']);$p['stage']='reset';$p['deadline']=time()+300;$r->session()->migrate(true);$r->session()->put(AccountCodeFlow::KEY,$p);return response()->json(['stage'=>'reset']);
    }
    public function reset(Request $r)
    {
        abort_if($r->user(),409);$p=$this->flow->pending($r);if(!$p||$p['stage']!=='reset'||empty($p['user_id']))$this->flow->fail('انتهت الجلسة. ابدأ الاستعادة مجددًا.');
        $u=User::find($p['user_id']);$d=$r->validate(['password'=>$this->flow->passwordRules($u&&$this->access->staff($u)?12:8)]);
        DB::transaction(function()use($p,$d){
            $u=User::query()->lockForUpdate()->find($p['user_id']);
            if(!$u||!$u->email_verified_at||!$this->access->active($u)||!hash_equals($this->access->fingerprint($u),(string)$p['fingerprint']))$this->flow->fail('انتهت الجلسة. ابدأ الاستعادة مجددًا.');
            $u->password=Hash::make($d['password']);$u->setRememberToken(Str::random(60));$u->save();
            DB::table('verification_codes')->where('user_id',$u->id)->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
        });
        $r->session()->forget(AccountCodeFlow::KEY);return response()->json(['stage'=>'login','message'=>'تم تغيير كلمة المرور. يمكنك تسجيل الدخول الآن.']);
    }
}
