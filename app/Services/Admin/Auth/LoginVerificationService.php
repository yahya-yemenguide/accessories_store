<?php
namespace App\Services\Admin\Auth;

use App\Mail\Admin\Auth\LoginVerification;
use App\Models\User;
use App\Services\Shared\Auth\{AccountAccess,LoginChallenge};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Mail,RateLimiter,Log};
use Illuminate\Validation\ValidationException;

final class LoginVerificationService
{
    public function __construct(private AccountAccess $access, private LoginChallenge $challenge) {}
    private function fail(string $message): never { throw ValidationException::withMessages(['code'=>$message]); }
    private function digest(int $userId,int $id,string $code): string
    { return hash_hmac('sha256',"dar-login|$userId|$id|$code",(string)config('app.key')); }
    public function issue(Request $r,User $u,?int $deadline=null): array
    {
        abort_unless($this->access->staff($u),403);
        $key='dar:otp:send:'.$u->id;
        if(RateLimiter::tooManyAttempts($key,4)) $this->fail('تم إرسال عدة رموز. حاول بعد دقائق.');
        RateLimiter::hit($key,900);
        $code=(string)random_int(100000,999999);
        $id=DB::transaction(function() use($u,$code){
            $locked=User::query()->lockForUpdate()->findOrFail($u->id);
            if(!$this->access->active($locked)||!hash_equals($this->access->fingerprint($locked),$this->access->fingerprint($u))) $this->fail('أعد تسجيل الدخول.');
            DB::table('verification_codes')->where('user_id',$u->id)->where('purpose','login')->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
            $id=DB::table('verification_codes')->insertGetId(['user_id'=>$u->id,'purpose'=>'login','destination'=>$u->email,'code_hash'=>'pending','attempts'=>0,'max_attempts'=>5,'expires_at'=>now()->addMinutes(2),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('verification_codes')->where('id',$id)->update(['code_hash'=>$this->digest($u->id,$id,$code)]);
            return $id;
        });
        try {
            // A log/array mailer is not a real delivery channel for a live OTP.
            if(in_array(config('mail.default'),['log','array'],true)) throw new \RuntimeException('Mail transport unavailable');
            Mail::to($u->email)->send(new LoginVerification($code));
        } catch(\Throwable $e) {
            DB::table('verification_codes')->where('id',$id)->update(['consumed_at'=>now(),'updated_at'=>now()]);
            Log::warning('Dar login verification delivery failed');
            $this->fail('تعذر إرسال رمز التحقق. تحقق من الاتصال ثم أعد المحاولة.');
        }
        $p=['user_id'=>$u->id,'fingerprint'=>$this->access->fingerprint($u),'stage'=>'login-verify','code_id'=>$id,'deadline'=>$deadline??time()+600,'resend_at'=>time()+45];
        $r->session()->put('dar.login.pending',$p);
        return $this->challenge->presentation($p,$u);
    }
    public function verify(array $p,User $u,string $code): bool
    {
        if (!$this->access->staff($u)) return false;
        return DB::transaction(function() use($p,$u,$code){
            $row=DB::table('verification_codes')->where('id',$p['code_id'])->where('user_id',$u->id)->where('purpose','login')->lockForUpdate()->first();
            if(!$row||$row->consumed_at||$row->destination!==$u->email||\Illuminate\Support\Carbon::parse($row->expires_at)->isPast()||$row->attempts >= $row->max_attempts) return false;
            $ok=hash_equals($row->code_hash,$this->digest($u->id,$row->id,$code));
            DB::table('verification_codes')->where('id',$row->id)->update(['attempts'=>$row->attempts+1,'consumed_at'=>($ok||$row->attempts+1 >= $row->max_attempts)?now():null,'updated_at'=>now()]);
            return $ok;
        });
    }
}
