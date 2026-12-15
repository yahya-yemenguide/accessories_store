<?php
namespace App\Http\Controllers\Front\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Shared\Auth\{AccountAccess,AccountCodeFlow,LoginChallenge,LoginSession};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,RateLimiter,Log};
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
final class GoogleController extends Controller
{
    public function __construct(private AccountAccess $access,private AccountCodeFlow $flow,private LoginChallenge $challenge,private LoginSession $session){}
    private function error(string $message){return redirect()->route('front.account')->with('dar.auth.message',$message);}
    public function start(Request $r)
    {
        if($r->user())return redirect()->to($this->access->destination($r->user()));
        if(!config('services.google.client_id')||!config('services.google.client_secret')||!config('services.google.redirect'))return $this->error('تسجيل Google غير مهيأ. استخدم البريد وكلمة المرور حاليًا.');
        $this->challenge->cancel($r);$r->session()->forget(AccountCodeFlow::KEY);return Socialite::driver('google')->redirect();
    }
    private function customer(User $u): bool {return $u->account_type==='customer'&&$this->access->active($u)&&!$u->must_change_password;}
    private function attach(User $u,array $p): void {DB::table('auth_identities')->insert(['user_id'=>$u->id,'provider'=>'google','provider_user_id'=>$p['subject'],'provider_email'=>$p['email'],'last_used_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);}
    private function complete(Request $r,User $u){$r->session()->forget(AccountCodeFlow::KEY);return $this->session->complete($r,$u);}
    public function callback(Request $r)
    {
        if($r->user())return redirect()->to($this->access->destination($r->user()));
        try{
            // Stateful OAuth: Socialite verifies the state parameter.
            $g=Socialite::driver('google')->user();$raw=$g->getRaw();$email=mb_strtolower(trim((string)$g->getEmail()));$subject=(string)$g->getId();
            if(!in_array($raw['email_verified']??$raw['verified_email']??false,[true,1,'true','1'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255||$subject===''||strlen($subject)>191)return $this->error('تعذر التحقق من بريد Google.');
            $r->session()->migrate(true);$p=['purpose'=>'google','email'=>$email,'subject'=>$subject,'deadline'=>time()+600];
            $identity=DB::table('auth_identities')->where('provider','google')->where('provider_user_id',$subject)->first();
            if($identity){$u=User::find($identity->user_id);if(!$u||!$this->customer($u)||mb_strtolower($u->email)!==$email)return $this->error('لا يمكن الدخول بهذا الحساب.');DB::table('auth_identities')->where('id',$identity->id)->update(['last_used_at'=>now(),'updated_at'=>now()]);$result=$this->complete($r,$u)->getData(true);return redirect()->to($result['redirect']);}
            $u=User::withTrashed()->whereRaw('LOWER(email) = ?',[$email])->first();
            if($u){if(!$this->customer($u)||DB::table('auth_identities')->where('user_id',$u->id)->where('provider','google')->exists())return $this->error('لا يمكن ربط الحساب. استخدم طريقة الدخول الحالية.');$r->session()->put(AccountCodeFlow::KEY,$p+['stage'=>'google-link','user_id'=>$u->id,'fingerprint'=>$this->access->fingerprint($u)]);return redirect()->route('front.account');}
            $active=$this->access->statusId('accounts','active');if($active===null)return $this->error('تعذر إنشاء الحساب حاليًا.');
            $u=DB::transaction(function()use($g,$p,$active){$u=new User();$u->name=mb_substr(trim((string)$g->getName())?:'عميل دار الكردي',0,255);$u->email=$p['email'];$u->password=Hash::make(Str::random(48));$u->account_type='customer';$u->role_id=null;$u->status_id=$active;$u->email_verified_at=now();$u->must_change_password=false;$u->save();$this->attach($u,$p);return $u;});
            $r->session()->put(AccountCodeFlow::KEY,$p+['stage'=>'google-complete','user_id'=>$u->id,'fingerprint'=>$this->access->fingerprint($u)]);return redirect()->route('front.account');
        }catch(\Throwable $e){Log::warning('Dar Google callback failed',['type'=>get_class($e)]);return $this->error('تعذر إكمال تسجيل Google. أعد المحاولة.');}
    }
    public function link(Request $r)
    {
        abort_if($r->user(),409);$d=$r->validate(['password'=>['required','string','max:72']]);$p=$this->flow->pending($r);if(!$p||$p['stage']!=='google-link')$this->flow->fail('انتهت جلسة الربط.');
        $key='dar:google:link:'.$p['user_id'];if(RateLimiter::tooManyAttempts($key,5))$this->flow->fail('محاولات كثيرة. حاول لاحقًا.');RateLimiter::hit($key,300);
        $u=DB::transaction(function()use($p,$d){$u=User::query()->lockForUpdate()->find($p['user_id']);if(!$u||!$this->customer($u)||!hash_equals($this->access->fingerprint($u),$p['fingerprint'])||strlen($d['password'])>72||!Hash::check($d['password'],$u->password))$this->flow->fail('تعذر إثبات ملكية الحساب.','password');if(DB::table('auth_identities')->where('provider','google')->where(function($q)use($u,$p){$q->where('user_id',$u->id)->orWhere('provider_user_id',$p['subject']);})->exists())$this->flow->fail('الحساب مرتبط بالفعل.');$this->attach($u,$p);return $u;});RateLimiter::clear($key);return $this->complete($r,$u);
    }
    public function finish(Request $r)
    {
        abort_if($r->user(),409);$p=$this->flow->pending($r);if(!$p||$p['stage']!=='google-complete')$this->flow->fail('انتهت الجلسة.');$skip=$r->boolean('skip');$d=$skip?[]:$r->validate(['password'=>$this->flow->passwordRules()]);
        $u=DB::transaction(function()use($p,$d,$skip){$u=User::query()->lockForUpdate()->find($p['user_id']);if(!$u||!$this->customer($u)||!hash_equals($this->access->fingerprint($u),$p['fingerprint']))$this->flow->fail('انتهت الجلسة.');if(!$skip){$u->password=Hash::make($d['password']);$u->save();}return $u;});return $this->complete($r,$u);
    }
}
