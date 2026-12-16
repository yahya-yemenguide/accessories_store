<?php

namespace App\Services\Shared\Auth;

use App\Mail\Admin\Auth\LoginVerification;
use App\Mail\Shared\Auth\AccountCode;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Log, Mail, RateLimiter};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Shared authentication state, delivery, rate limits and session management. */
final class AccountService
{
    public const PENDING = 'dar.account.pending';
    public const STAGES = ['verify','login-verify','reset-verify','reset','force-password','google-link','google-complete'];

    public function __construct(public AccountAccess $access, private LoginAudit $audit) {}

    public function error(string $message, int $status=422): never
    {
        throw new HttpResponseException(response()->json(['message'=>$message], $status));
    }

    public function field(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }

    public function guest(Request $r): void
    {
        if ($r->user()) $this->error('أنت مسجل الدخول بالفعل. سجّل الخروج أولًا.', 409);
    }

    public function normalizeEmail(Request $r): void
    {
        if (is_string($r->input('email'))) $r->merge(['email'=>mb_strtolower(trim($r->input('email')))]);
    }

    public function passwordRules(int $min=8): array
    {
        return ['required','string','min:'.$min,'max:72',function($attribute,$value,$fail){
            if (is_string($value) && strlen($value)>72) $fail('كلمة المرور طويلة جدًا (72 بايت كحد أقصى).');
        }];
    }

    public function newPassword(Request $r, int $min=8, array $extra=[]): array
    {
        return $r->validate($extra+[
            'password'=>$this->passwordRules($min),
            'password_confirmation'=>['required','string','same:password'],
        ], [
            'name.required'=>'أدخل الاسم.', 'name.string'=>'الاسم غير صالح.', 'name.max'=>'الاسم طويل جدًا.',
            'email.required'=>'أدخل البريد الإلكتروني.', 'email.email'=>'أدخل بريدًا إلكترونيًا صحيحًا.', 'email.max'=>'البريد الإلكتروني طويل جدًا.',
            'password.required'=>'أدخل كلمة المرور.', 'password.string'=>'كلمة المرور غير صالحة.',
            'password.min'=>'كلمة المرور يجب ألا تقل عن '.$min.' أحرف.', 'password.max'=>'كلمة المرور طويلة جدًا.',
            'password_confirmation.required'=>'أعد كتابة كلمة المرور.', 'password_confirmation.same'=>'كلمتا المرور غير متطابقتين.',
        ]);
    }

    public function findIdentifier(string $id): ?User
    {
        return User::query()->whereRaw('LOWER('.(str_contains($id,'@')?'email':'username').') = ?',[$id])->first();
    }

    public function findEmail(string $email, bool $withTrashed=false): ?User
    {
        $query=$withTrashed?User::withTrashed():User::query();
        return $query->whereRaw('LOWER(email) = ?',[$email])->first();
    }

    public function checkPassword(?User $u, string $password): bool
    {
        try {
            // Perform a bcrypt check even for a missing account.
            return Hash::check($password,$u?->getAuthPassword()??'$2y$12$l1Cs2WKbaethyHAiMXKP9uGsKNW/dH89L1I.L1AE4sjuiVFUt4nSO') && $u!==null;
        } catch (\RuntimeException) { return false; }
    }

    public function activeId(): int
    {
        return $this->access->statusId('accounts','active') ?? throw new \RuntimeException('Account reference statuses are missing.');
    }

    public function activatable(User $u): bool
    {
        $pending=$this->access->statusId('accounts','pending');
        $active=$this->access->statusId('accounts','active');
        return !$u->trashed() && $u->account_type==='customer' && $u->role_id===null
            && !$u->email_verified_at && $u->status_id!==null
            && ($u->status_id===$pending || $u->status_id===$active);
    }

    public function recoverable(User $u): bool
    {
        return $this->access->active($u) || $this->activatable($u);
    }

    public function googleEligible(User $u): bool
    {
        return $u->account_type==='customer' && $this->access->active($u) && !$u->must_change_password;
    }

    public function throttle(string $key, int $limit, int $seconds, string $message): void
    {
        if (RateLimiter::tooManyAttempts($key,$limit)) {
            $retry=max(1,RateLimiter::availableIn($key));
            throw new HttpResponseException(response()->json(['message'=>$message,'retry_after'=>$retry],429)->header('Retry-After',(string)$retry));
        }
        RateLimiter::hit($key,$seconds);
    }

    public function loginRate(Request $r, string $identifier): string
    {
        $key='dar:auth:login:'.hash('sha256',$identifier.'|'.$r->ip());
        $this->throttle('dar:auth:login:ip:'.hash('sha256',(string)$r->ip()),40,60,'محاولات كثيرة. انتظر دقيقة ثم حاول مجددًا.');
        $this->throttle($key,5,60,'محاولات كثيرة. انتظر دقيقة ثم حاول مجددًا.');
        return $key;
    }

    public function audit(Request $r,string $action,string $result,?User $u=null): void
    {
        $this->audit->write($r,$action,$result,$u);
    }

    public function clear(Request $r): void
    {
        $p=$r->session()->pull(self::PENDING);
        $r->session()->forget(['dar.login.pending','state','code_verifier']);
        if (is_array($p) && isset($p['code_id'])) {
            DB::table('verification_codes')->where('id',$p['code_id'])->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
        }
    }

    public function begin(Request $r): void
    {
        $this->clear($r);
        $r->session()->migrate(true);
    }

    public function pending(Request $r): ?array
    {
        $p=$r->session()->get(self::PENDING);
        if (!is_array($p) || ($p['deadline']??0)<=now()->timestamp || !in_array($p['stage']??'',self::STAGES,true)) {
            if (is_array($p)) $this->clear($r);
            return null;
        }
        if (empty($p['flow_id'])) {
            $p['flow_id']=Str::random(32);
            $r->session()->put(self::PENDING,$p);
        }
        return $p;
    }

    public function requireStage(Request $r, string ...$stages): array
    {
        $p=$this->pending($r);
        if (!$p || !in_array($p['stage'],$stages,true)) {
            throw new HttpResponseException(response()->json(['stage'=>'expired','message'=>'انتهت الجلسة. ابدأ العملية من جديد.'],422));
        }
        if (($r->ajax() || $r->hasHeader('X-DK-Flow')) && !hash_equals((string)($p['flow_id']??''),(string)$r->header('X-DK-Flow'))) {
            $this->error('تغيرت جلسة التحقق في نافذة أخرى. حدّث الصفحة.',409);
        }
        return $p;
    }

    public function presentation(array $p): array
    {
        $parts=explode('@',$p['email']??'',2);
        return ['stage'=>$p['stage'],'area'=>$p['area']??'front','flow_id'=>$p['flow_id']??null,
            'masked_email'=>isset($parts[1])?mb_substr($parts[0],0,1).'•••@'.$parts[1]:'',
            'retry_after'=>max(0,($p['resend_at']??0)-now()->timestamp)];
    }

    public function userState(User $u, string $purpose, string $stage): array
    {
        return ['purpose'=>$purpose,'stage'=>$stage,'email'=>$u->email,'user_id'=>$u->id,
            'fingerprint'=>$this->access->fingerprint($u),'area'=>$this->access->staff($u)?'admin':'front',
            'deadline'=>now()->timestamp+900];
    }

    public function lockedUser(array $p): User
    {
        $u=User::query()->lockForUpdate()->find($p['user_id']??null);
        if (!$u || !hash_equals($this->access->fingerprint($u),(string)($p['fingerprint']??''))) {
            $this->error('انتهت صلاحية هذه العملية. أعد تسجيل الدخول.');
        }
        return $u;
    }

    private function digest(array $p,string $code): string
    {
        return hash_hmac('sha256',implode('|',[$p['purpose'],$p['email'],$p['nonce'],$code]),(string)config('app.key'));
    }

    /** Existing accounts use the verification_codes table; new accounts stay in the session until proof of email. */
    public function issue(Request $r,array $p,bool $deliver=true): array
    {
        $this->throttle('dar:auth:send:ip:'.hash('sha256',(string)$r->ip()),30,900,'طلبات كثيرة. حاول بعد قليل.');
        $this->throttle('dar:auth:send:'.hash('sha256',$p['purpose'].'|'.mb_strtolower($p['email'])),5,900,'تم طلب عدة رموز. حاول لاحقًا.');
        // Preserve the previous challenge until the replacement is accepted by mail.
        $previous = $r->session()->get(self::PENDING);
        $previous = is_array($previous) && ($previous['flow_id']??null) === ($p['flow_id']??null)
            && ($previous['purpose']??null) === $p['purpose'] ? $previous : null;
        $oldCodeId = $previous['code_id'] ?? null;
        unset($p['code_id'], $p['delivery_pending']);
        // Keep a stable identifier across resends; permit a new code after expiry,
        // with an absolute 30-minute limit and the existing per-email/IP rate limits.
        $p['flow_id']??=Str::random(32);
        $p['flow_started_at']??=now()->timestamp;
        $p['deadline']=min($p['flow_started_at']+1800,now()->timestamp+900);
        if ($p['deadline']<=now()->timestamp) $this->error('انتهت جلسة التحقق. ابدأ العملية من جديد.',422);
        $code=(string)random_int(100000,999999);
        $p['nonce']=bin2hex(random_bytes(24));
        $p['hash']=$this->digest($p,$code);
        $p['attempts']=0;
        $p['expires']=min(now()->timestamp+($p['purpose']==='login'?120:300),$p['deadline']);
        $p['resend_at']=now()->timestamp+45;
        if ($deliver && !empty($p['user_id'])) {
            $p['code_id']=DB::table('verification_codes')->insertGetId([
                'user_id'=>$p['user_id'],'purpose'=>$p['purpose'],'destination'=>$p['email'],
                'code_hash'=>$p['hash'],'attempts'=>0,'max_attempts'=>5,'expires_at'=>now()->setTimestamp($p['expires']),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            unset($p['hash']);
        }
        if ($deliver) {
            try {
                if (in_array(config('mail.default'),['log','array'],true)) throw new \RuntimeException('Mail transport is not configured');
                Mail::to($p['email'])->send($p['purpose']==='login'?new LoginVerification($code):new AccountCode($code,$p['purpose']==='reset'?'reset':'register'));
            } catch (\Throwable $e) {
                if (isset($p['code_id'])) DB::table('verification_codes')->where('id',$p['code_id'])->update(['consumed_at'=>now(),'updated_at'=>now()]);
                Log::warning('Dar authentication email delivery failed',['purpose'=>$p['purpose'],'type'=>get_class($e)]);
                if ($previous) {
                    // Failed delivery cannot invalidate a still-valid earlier code.
                    $previous['resend_at']=now()->timestamp+45;
                    $r->session()->put(self::PENDING,$previous);
                    if ($p['purpose']==='reset') return $this->presentation($previous);
                    throw new HttpResponseException(response()->json([
                        'message'=>'تعذر إرسال رمز جديد. يمكنك استخدام الرمز السابق إذا كان لا يزال صالحًا، أو إعادة المحاولة بعد العداد.',
                        'retry_after'=>45,
                    ],503));
                }
                if ($p['purpose']!=='reset') {
                    $this->error('تعذر إرسال رمز التحقق. تأكد من إعدادات البريد ثم حاول مجددًا.',503);
                }
                // Keep the real user/fingerprint so a later resend can recover.
                // Never accept the code for a failed initial delivery.
                unset($p['code_id'],$p['hash']);
                $p['delivery_pending']=true;
                $p['hash']=$this->digest($p,$code);
            }
        } else {
            // Unknown reset email: preserve the same external behavior, but no proof.
            $p['delivery_pending']=true;
        }
        if ($oldCodeId) {
            DB::table('verification_codes')->where('id',$oldCodeId)->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
        }
        $r->session()->put(self::PENDING,$p);
        return $this->presentation($p);
    }

    public function resend(Request $r,string ...$stages): array
    {
        $p=$this->requireStage($r,...$stages);
        $wait=max(0,($p['resend_at']??0)-now()->timestamp);
        if ($wait) throw new HttpResponseException(response()->json(['message'=>'انتظر حتى انتهاء عداد إعادة الإرسال.','retry_after'=>$wait],429));
        if (!empty($p['user_id'])) {
            $u=User::find($p['user_id']);
            if (!$u || !$this->recoverable($u) || !hash_equals($this->access->fingerprint($u),(string)$p['fingerprint'])) $this->error('تغيرت حالة الحساب. ابدأ العملية من جديد.');
        }
        return $this->issue($r,$p,$p['purpose']==='register'||!empty($p['user_id']));
    }

    /** OTP verification is serialized by the route's session lock and, for existing users, a DB row lock. */
    public function verifyCode(Request $r,string $stage): array
    {
        $data=$r->validate(['code'=>['required','digits:6']],['code.required'=>'أدخل رمز التحقق.','code.digits'=>'أدخل رمز التحقق المكون من 6 أرقام.']);
        $p=$this->requireStage($r,$stage);
        if (($p['expires']??0)<=now()->timestamp || ($p['attempts']??5)>=5) $this->field('code','انتهت صلاحية الرمز. اطلب رمزًا جديدًا.');
        $this->throttle('dar:auth:otp:ip:'.hash('sha256',(string)$r->ip()),60,900,'محاولات كثيرة. حاول لاحقًا.');
        $this->throttle('dar:auth:otp:'.hash('sha256',$p['purpose'].'|'.mb_strtolower($p['email'])),20,900,'محاولات كثيرة. حاول لاحقًا.');
        $digest=$this->digest($p,(string)$data['code']);
        $p['attempts']++;
        $r->session()->put(self::PENDING,$p);
        if (isset($p['code_id'])) {
            $ok=DB::transaction(function()use($p,$digest){
                $row=DB::table('verification_codes')->where('id',$p['code_id'])->where('user_id',$p['user_id'])->where('purpose',$p['purpose'])->lockForUpdate()->first();
                if (!$row||$row->consumed_at||$row->destination!==$p['email']||\Illuminate\Support\Carbon::parse($row->expires_at)->isPast()||$row->attempts >= $row->max_attempts) return false;
                $ok=hash_equals($row->code_hash,$digest);
                DB::table('verification_codes')->where('id',$row->id)->update(['attempts'=>$row->attempts+1,'consumed_at'=>($ok||$row->attempts+1 >= $row->max_attempts)?now():null,'updated_at'=>now()]);
                return $ok;
            });
        } else {
            $ok=isset($p['hash'])&&hash_equals($p['hash'],$digest);
        }
        if (!$ok || !empty($p['delivery_pending']) || ($p['purpose']==='reset'&&empty($p['user_id']))) $this->field('code','رمز التحقق غير صحيح أو منتهي.');
        // Never allow the same successful challenge to be replayed.
        $r->session()->forget(self::PENDING);
        unset($p['hash'],$p['nonce'],$p['code_id'],$p['expires'],$p['attempts'],$p['resend_at']);
        return $p;
    }

    public function nextStage(Request $r,array $p,string $stage,int $seconds=600): array
    {
        $p['stage']=$stage;$p['deadline']=now()->timestamp+$seconds;
        $p['flow_id']??=Str::random(32);
        $r->session()->migrate(true);
        $r->session()->put(self::PENDING,$p);
        return $this->presentation($p);
    }

    public function afterProof(Request $r,User $u): array
    {
        if (!$this->access->active($u)||!$u->email_verified_at) $this->error('الحساب غير متاح للدخول.',403);
        if ($u->must_change_password) return $this->nextStage($r,$this->userState($u,'force','force-password'),'force-password');
        return $this->complete($r,$u);
    }

    public function complete(Request $r,User $u): array
    {
        $fingerprint=$this->access->fingerprint($u);
        $u->refresh();
        if (!hash_equals($fingerprint,$this->access->fingerprint($u))) $this->error('تغيرت بيانات الحساب. أعد تسجيل الدخول.');
        if (!$this->access->active($u)||$u->must_change_password||!$u->email_verified_at) $this->error('لا يمكن متابعة تسجيل الدخول.',403);
        $intended=$r->session()->pull('dar.login.intended');
        $destination=$this->access->destination($u,is_array($intended)?$intended:null);
        $this->clear($r);
        $u->last_login_at=now();$u->save();
        Auth::login($u,false);
        $r->session()->regenerate(true);
        $r->session()->put('dar.login.fingerprint',$this->access->fingerprint($u));
        $this->audit($r,'auth.login','success',$u);
        return ['stage'=>'done','redirect'=>$destination];
    }

    public function newCustomer(string $name,string $email,string $hash): User
    {
        $u=new User();$u->name=$name;$u->email=$email;$u->password=$hash;
        $u->account_type='customer';$u->role_id=null;$u->status_id=$this->activeId();
        $u->email_verified_at=now();$u->must_change_password=false;$u->save();
        return $u;
    }

    public function changePassword(User $u,string $password,bool $clearForced=false): void
    {
        $u->password=Hash::make($password);$u->setRememberToken(Str::random(60));
        if ($clearForced) $u->must_change_password=false;
        $u->save();
        DB::table('verification_codes')->where('user_id',$u->id)->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
    }

    public function logout(Request $r)
    {
        if ($u=$r->user()) $this->audit($r,'auth.logout','success',$u);
        $this->clear($r);Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
        return $r->expectsJson()?response()->json(['redirect'=>route('front.account')]):redirect()->route('front.account');
    }
}
