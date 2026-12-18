<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Shared\Auth\AccountService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Log,RateLimiter};
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/** One public entry point for all customer, owner and employee authentication. */
final class AccountController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function page(Request $r)
    {
        if ($r->user()) return redirect()->to($this->accounts->access->destination($r->user()));
        if ($this->setupAllowedTransport($r) && $this->accounts->ownerSetupAvailable()) {
            return redirect()->route('auth.setup')->header('Cache-Control','private, no-store, max-age=0');
        }
        $p=$this->accounts->pending($r);
        return response()->view('front.auth.index',[
            'loginState'=>$p?$this->accounts->presentation($p):['stage'=>'login'],
            'setupAvailable'=>false,
        ]);
    }

    private function setupAllowedTransport(Request $r): bool
    {
        return $r->isSecure() || app()->environment('local','testing');
    }

    public function setupPage(Request $r)
    {
        abort_unless($this->setupAllowedTransport($r) && $this->accounts->setupEnabled(),404);
        abort_if($r->user(),404);
        abort_unless($this->accounts->ownerSetupAvailable(),404);
        return response()->view('front.auth.index',[
            'loginState'=>['stage'=>'setup'], 'setupAvailable'=>true,
        ])->header('Cache-Control','private, no-store, max-age=0');
    }

    public function setupStore(Request $r)
    {
        abort_unless($r->expectsJson() && $this->setupAllowedTransport($r) && $this->accounts->setupEnabled(),404);
        $this->accounts->guest($r);
        abort_unless($this->accounts->ownerSetupAvailable(),404);
        // Bound attempts before testing the secret. Do not put the key in a URL, log or session.
        $rate='dar:auth:setup:'.hash('sha256',(string)$r->ip());
        $this->accounts->throttle($rate,10,600,'محاولات كثيرة. حاول بعد عشر دقائق.');
        $key=$r->input('setup_key');
        if (!is_string($key) || !$this->accounts->setupKeyMatches($key)) {
            $this->accounts->field('setup_key','مفتاح التهيئة غير صحيح.');
        }
        RateLimiter::clear($rate);
        // Do not accept role/status/verification flags from the browser.
        $this->accounts->normalizeEmail($r);
        $data=$this->accounts->newPassword($r,12,[
            'name'=>['required','string','max:255'],
            'email'=>['required','email','max:255'],
            'username'=>['required','string','alpha_dash:ascii','max:100'],
        ]);
        try {
            $owner=$this->accounts->provisionOwner($data,$key);
        } catch (UniqueConstraintViolationException) {
            $this->accounts->error('تعارضت البيانات أو سبقتك عملية تهيئة أخرى. حدّث الصفحة.',409);
        } catch (\DomainException $e) {
            Log::warning('Dar owner setup reference data not ready');
            $this->accounts->error('بيانات النظام المرجعية غير مكتملة أو غير مفعلة. راجع تهيئة قاعدة البيانات.',503);
        }
        if (!$owner) $this->accounts->error('تم إغلاق التهيئة. انتقل إلى تسجيل الدخول.',409);
        $this->accounts->clear($r);
        $r->session()->migrate(true);
        $this->accounts->audit($r,'auth.owner_setup','success',$owner);
        // No auto-login: normal staff email OTP and forced password change still apply.
        return response()->json(['stage'=>'login','setup_complete'=>true,'message'=>'تم إنشاء المدير الرئيسي. سجّل الدخول بالبيانات التي اخترتها ثم أدخل رمز التحقق المرسل إلى بريدك للانتقال إلى لوحة الإدارة.','level'=>'success']);
    }

    /** Read the current session, without creating or bypassing any verification proof. */
    public function sessionState(Request $r)
    {
        $p=$this->accounts->pending($r);
        $state=$r->user()
            ? ['stage'=>'done','redirect'=>$this->accounts->access->destination($r->user())]
            : ($p?$this->accounts->presentation($p):['stage'=>'login']);
        return response()->json($state+['csrf_token'=>$r->session()->token()])
            ->header('Cache-Control','private, no-store, max-age=0');
    }

    public function login(Request $r)
    {
        if ($u=$r->user()) return response()->json(['stage'=>'done','redirect'=>$this->accounts->access->destination($u)]);
        $data=$r->validate([
            'identifier'=>['required','string','max:255'],
            'password'=>['required','string','max:72',function($a,$v,$fail){if(is_string($v)&&strlen($v)>72)$fail('كلمة المرور طويلة جدًا.');}],
        ],['identifier.required'=>'أدخل البريد الإلكتروني أو اسم المستخدم.','identifier.string'=>'بيانات الدخول غير صالحة.','identifier.max'=>'بيانات الدخول طويلة جدًا.','password.required'=>'أدخل كلمة المرور.','password.string'=>'كلمة المرور غير صالحة.','password.max'=>'كلمة المرور طويلة جدًا.']);
        $id=mb_strtolower(trim($data['identifier']));
        $key=$this->accounts->loginRate($r,$id);
        $u=$this->accounts->findIdentifier($id);
        if (!$this->accounts->checkPassword($u,$data['password'])) {
            $this->accounts->audit($r,'auth.login','failed');
            $this->accounts->error('البريد الإلكتروني أو اسم المستخدم أو كلمة المرور غير صحيحة.');
        }
        if (!$this->accounts->access->active($u)&&!$this->accounts->activatable($u)) {
            $this->accounts->audit($r,'auth.login','denied',$u);
            $this->accounts->error('هذا الحساب غير متاح للدخول حاليًا. تواصل مع الدعم.',403);
        }
        RateLimiter::clear($key);
        $this->accounts->begin($r);
        // Verified administrator: password login on any device, using stored email proof.
        // Unverified administrator and employees still require their email code.
        if ($this->accounts->access->staff($u)
            && ($u->account_type !== 'admin' || !$u->email_verified_at)) {
            return response()->json($this->accounts->issue($r,$this->accounts->userState($u,'login','login-verify')));
        }
        if ($this->accounts->activatable($u)) {
            return response()->json($this->accounts->issue($r,$this->accounts->userState($u,'activate','verify')));
        }
        return response()->json($this->accounts->afterProof($r,$u));
    }

    public function register(Request $r)
    {
        $this->accounts->guest($r);
        $this->accounts->normalizeEmail($r);
        $data=$this->accounts->newPassword($r,8,[
            'name'=>['required','string','max:255'], 'email'=>['required','email','max:255'],
        ]);
        if ($this->accounts->findEmail($data['email'],true)) {
            $this->accounts->field('email','هذا البريد غير متاح لإنشاء حساب جديد. سجّل الدخول أو استعد كلمة المرور.');
        }
        $this->accounts->activeId();
        $this->accounts->begin($r);
        return response()->json($this->accounts->issue($r,[
            'purpose'=>'register','stage'=>'verify','area'=>'front','name'=>trim($data['name']),'email'=>$data['email'],
            'password_hash'=>Hash::make($data['password']),'deadline'=>now()->timestamp+900,
        ]));
    }

    public function verifyRegistration(Request $r)
    {
        $this->accounts->guest($r);
        $p=$this->accounts->verifyCode($r,'verify');
        try {
            $u=DB::transaction(function()use($p){
                if ($p['purpose']==='activate') {
                    $u=$this->accounts->lockedUser($p);
                    if (!$this->accounts->activatable($u)) $this->accounts->error('تغيرت حالة الحساب. أعد تسجيل الدخول.');
                    $u->status_id=$this->accounts->activeId();$u->email_verified_at=now();$u->save();
                    return $u;
                }
                if ($p['purpose']!=='register') $this->accounts->error('انتهت صلاحية العملية.');
                return $this->accounts->newCustomer($p['name'],$p['email'],$p['password_hash']);
            });
        } catch (UniqueConstraintViolationException) {
            $this->accounts->error('أصبح البريد مرتبطًا بحساب. عُد إلى تسجيل الدخول.');
        }
        $this->accounts->audit($r,'auth.email_verified','success',$u);
        return response()->json($this->accounts->afterProof($r,$u));
    }

    public function verifyLogin(Request $r)
    {
        $this->accounts->guest($r);
        $p=$this->accounts->verifyCode($r,'login-verify');
        $u=DB::transaction(function()use($p){
            $u=$this->accounts->lockedUser($p);
            if (!$this->accounts->access->staff($u)||!$this->accounts->access->active($u)) $this->accounts->error('الحساب غير متاح للدخول.',403);
            if (!$u->email_verified_at) {$u->email_verified_at=now();$u->save();}
            return $u;
        });
        $this->accounts->audit($r,'auth.login_otp','success',$u);
        return response()->json($this->accounts->afterProof($r,$u));
    }

    public function resendLogin(Request $r)
    {
        $this->accounts->guest($r);
        return response()->json($this->accounts->resend($r,'login-verify'));
    }

    public function resendOtp(Request $r)
    {
        $this->accounts->guest($r);
        return response()->json($this->accounts->resend($r,'verify','reset-verify'));
    }

    public function forgotPassword(Request $r)
    {
        $this->accounts->guest($r);
        $this->accounts->normalizeEmail($r);
        $data=$r->validate(['email'=>['required','email','max:255']],['email.required'=>'أدخل بريدك الإلكتروني.','email.email'=>'أدخل بريدًا إلكترونيًا صحيحًا.','email.max'=>'البريد طويل جدًا.']);
        $u=$this->accounts->findEmail($data['email']);
        $eligible=$u&&$this->accounts->recoverable($u);
        $this->accounts->begin($r);
        // The same outward response prevents disclosure of whether an email exists.
        $p=$eligible?$this->accounts->userState($u,'reset','reset-verify'):[
            'purpose'=>'reset','stage'=>'reset-verify','area'=>'front','email'=>$data['email'],'deadline'=>now()->timestamp+900,
        ];
        return response()->json($this->accounts->issue($r,$p,(bool)$eligible));
    }

    public function verifyResetCode(Request $r)
    {
        $this->accounts->guest($r);
        $p=$this->accounts->verifyCode($r,'reset-verify');
        DB::transaction(function()use($p){
            $u=$this->accounts->lockedUser($p);
            if (!$this->accounts->recoverable($u)) $this->accounts->error('لم يعد الحساب متاحًا للاستعادة.');
        });
        return response()->json($this->accounts->nextStage($r,$p,'reset',300));
    }

    public function resetPassword(Request $r)
    {
        $this->accounts->guest($r);
        $p=$this->accounts->requireStage($r,'reset');
        $data=$this->accounts->newPassword($r,($p['area']??'front')==='admin'?12:8);
        $u=DB::transaction(function()use($p,$data){
            $u=$this->accounts->lockedUser($p);
            if (!$this->accounts->recoverable($u)) $this->accounts->error('لم يعد الحساب متاحًا للاستعادة.');
            if ($this->accounts->activatable($u)) {
                $u->email_verified_at=now();$u->status_id=$this->accounts->activeId();
            }
            // Password recovery still requires its own code; normal login and mandatory password changes remain enforced.
            $this->accounts->changePassword($u,$data['password']);
            return $u;
        });
        $this->accounts->clear($r);$r->session()->migrate(true);
        $this->accounts->audit($r,'auth.password_reset','success',$u);
        return response()->json(['stage'=>'login','message'=>'تم تغيير كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.','level'=>'success']);
    }

    public function forceChangePassword(Request $r)
    {
        $this->accounts->guest($r);
        $p=$this->accounts->requireStage($r,'force-password');
        $area=$r->routeIs('auth.front.force-password')?'front':'admin';
        if (($p['area']??'')!==$area) $this->accounts->error('لا تملك صلاحية تنفيذ هذه العملية.',403);
        $data=$this->accounts->newPassword($r,12);
        $u=DB::transaction(function()use($p,$data,$area){
            $u=$this->accounts->lockedUser($p);
            if (!$this->accounts->access->active($u)||!$u->email_verified_at||!$u->must_change_password||($this->accounts->access->staff($u)?'admin':'front')!==$area) $this->accounts->error('انتهت صلاحية العملية.',403);
            if ($this->accounts->checkPassword($u,$data['password'])) $this->accounts->field('password','اختر كلمة مرور مختلفة عن كلمة المرور المؤقتة.');
            $this->accounts->changePassword($u,$data['password'],true);
            return $u;
        });
        $this->accounts->audit($r,'auth.first_password','success',$u);
        return response()->json($this->accounts->complete($r,$u));
    }

    public function cancel(Request $r)
    {
        $p=$this->accounts->pending($r);
        if ($p && ($r->ajax() || $r->hasHeader('X-DK-Flow')) && !hash_equals((string)($p['flow_id']??''),(string)$r->header('X-DK-Flow'))) {
            $this->accounts->error('تغيرت جلسة التحقق في نافذة أخرى. حدّث الصفحة.',409);
        }
        $this->accounts->clear($r);
        return response()->json(['stage'=>'login']);
    }

    public function logout(Request $r) { return $this->accounts->logout($r); }

    private function googleError(string $message)
    {
        return redirect()->route('front.account')->with('dar.auth.message',$message);
    }

    public function googleLogin(Request $r)
    {
        if ($r->user()) return redirect()->to($this->accounts->access->destination($r->user()));
        if (!config('services.google.client_id')||!config('services.google.client_secret')||!config('services.google.redirect')) return $this->googleError('تسجيل الدخول عبر Google غير مهيأ. استخدم البريد وكلمة المرور حاليًا.');
        $this->accounts->begin($r);
        try { return Socialite::driver('google')->redirect(); }
        catch (\Throwable $e) {Log::warning('Dar Google start failed',['type'=>get_class($e)]);return $this->googleError('تعذر الاتصال بـ Google. حاول مجددًا.');}
    }

    public function googleCallback(Request $r)
    {
        if ($r->user()) return redirect()->to($this->accounts->access->destination($r->user()));
        try {
            // Socialite validates OAuth state. Never use stateless() here.
            $g=Socialite::driver('google')->user();$raw=$g->getRaw();
            $email=mb_strtolower(trim((string)$g->getEmail()));$subject=(string)$g->getId();
            if (!in_array($raw['email_verified']??$raw['verified_email']??false,[true,1,'1','true'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255||$subject===''||strlen($subject)>191) return $this->googleError('تعذر التحقق من بريد Google.');
            $this->accounts->begin($r);
            $identity=DB::table('auth_identities')->where('provider','google')->where('provider_user_id',$subject)->first();
            if ($identity) {
                $u=User::find($identity->user_id);
                if (!$u||!$this->accounts->googleEligible($u)||mb_strtolower($u->email)!==$email) return $this->googleError('لا يمكن الدخول بهذا الحساب عبر Google.');
                DB::table('auth_identities')->where('id',$identity->id)->update(['last_used_at'=>now(),'updated_at'=>now()]);
                return redirect()->to($this->accounts->complete($r,$u)['redirect']);
            }
            $p=['purpose'=>'google','area'=>'front','email'=>$email,'subject'=>$subject,'name'=>mb_substr(trim((string)$g->getName())?:('عميل '.\App\Services\Shared\System\StoreIdentity::current()['name']),0,255),'deadline'=>now()->timestamp+600];
            $u=$this->accounts->findEmail($email,true);
            if ($u) {
                if (!$this->accounts->googleEligible($u)||DB::table('auth_identities')->where('user_id',$u->id)->where('provider','google')->exists()) return $this->googleError('لا يمكن ربط هذا الحساب. استخدم طريقة الدخول الحالية.');
                $p['user_id']=$u->id;$p['fingerprint']=$this->accounts->access->fingerprint($u);
                $this->accounts->nextStage($r,$p,'google-link');
            } else {
                $this->accounts->nextStage($r,$p,'google-complete');
            }
            return redirect()->route('front.account');
        } catch (\Throwable $e) {
            Log::warning('Dar Google callback failed',['type'=>get_class($e)]);
            return $this->googleError('تعذر إكمال تسجيل Google. أعد المحاولة.');
        }
    }

    private function attachGoogle(User $u,array $p): void
    {
        DB::table('auth_identities')->insert([
            'user_id'=>$u->id,'provider'=>'google','provider_user_id'=>$p['subject'],'provider_email'=>$p['email'],
            'last_used_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
        ]);
    }

    public function linkGoogle(Request $r)
    {
        $this->accounts->guest($r);$p=$this->accounts->requireStage($r,'google-link');
        $data=$r->validate(['password'=>['required','string','max:72']],['password.required'=>'أدخل كلمة المرور الحالية.','password.max'=>'كلمة المرور طويلة جدًا.']);
        $this->accounts->throttle('dar:auth:google-link:'.$p['user_id'],5,300,'محاولات كثيرة. حاول لاحقًا.');
        try {
            $u=DB::transaction(function()use($p,$data){
                $u=$this->accounts->lockedUser($p);
                if (!$this->accounts->googleEligible($u)||mb_strtolower($u->email)!==$p['email']) $this->accounts->error('لا يمكن ربط هذا الحساب.',403);
                if (strlen($data['password'])>72||!$this->accounts->checkPassword($u,$data['password'])) $this->accounts->field('password','كلمة المرور الحالية غير صحيحة.');
                $this->attachGoogle($u,$p);return $u;
            });
        } catch (UniqueConstraintViolationException) { $this->accounts->error('هذا الحساب مرتبط بالفعل. عُد إلى تسجيل الدخول.'); }
        return response()->json($this->accounts->complete($r,$u));
    }

    public function setGooglePassword(Request $r)
    {
        $this->accounts->guest($r);$p=$this->accounts->requireStage($r,'google-complete');
        $skip=$r->boolean('skip');
        $data=$skip?[]:$this->accounts->newPassword($r);
        try {
            $u=DB::transaction(function()use($p,$data,$skip){
                // A Google-only account receives an unusable random local password.
                $u=$this->accounts->newCustomer($p['name'],$p['email'],Hash::make($skip?Str::random(48):$data['password']));
                $this->attachGoogle($u,$p);return $u;
            });
        } catch (UniqueConstraintViolationException) { $this->accounts->error('أصبح البريد مرتبطًا بحساب آخر. عُد إلى تسجيل الدخول.'); }
        return response()->json($this->accounts->complete($r,$u));
    }
}
