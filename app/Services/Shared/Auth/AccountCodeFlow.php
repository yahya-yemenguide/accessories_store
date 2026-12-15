<?php
namespace App\Services\Shared\Auth;
use App\Mail\Shared\Auth\AccountCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Mail,Log,RateLimiter};
use Illuminate\Validation\ValidationException;
final class AccountCodeFlow
{
    public const KEY='dar.account.pending';
    public function fail(string $message,string $field='code'): never {throw ValidationException::withMessages([$field=>$message]);}
    public function pending(Request $r): ?array
    {
        $p=$r->session()->get(self::KEY);
        if(!is_array($p)||($p['deadline']??0)<=time()){$r->session()->forget(self::KEY);return null;}
        return $p;
    }
    public function present(array $p): array
    {
        $parts=explode('@',$p['email'],2);
        return ['stage'=>$p['stage'],'masked_email'=>mb_substr($parts[0],0,1).'•••@'.($parts[1]??''),'retry_after'=>max(0,($p['resend_at']??0)-time())];
    }
    private function digest(array $p,string $code): string {return hash_hmac('sha256',$p['purpose'].'|'.$p['email'].'|'.$p['nonce'].'|'.$code,(string)config('app.key'));}
    public function issue(Request $r,array $p,bool $deliver=true): array
    {
        $keys=['dar:account:send:'.hash('sha256',$p['email']),'dar:account:ip:'.hash('sha256',(string)$r->ip())];
        foreach($keys as $i=>$key)if(RateLimiter::tooManyAttempts($key,$i===0?5:25))$this->fail('محاولات كثيرة. حاول لاحقًا.');
        foreach($keys as $key)RateLimiter::hit($key,900);
        $code=(string)random_int(100000,999999);$p['nonce']=bin2hex(random_bytes(24));$p['hash']=$this->digest($p,$code);$p['attempts']=0;
        $p['expires']=min(time()+300,$p['deadline']);$p['resend_at']=time()+45;$p['stage']=$p['purpose']==='reset'?'reset-verify':'verify';
        // Invalidate the old code before attempting delivery.
        $r->session()->forget(self::KEY);
        if($deliver){try{
            if(in_array(config('mail.default'),['log','array'],true))throw new \RuntimeException('Mail transport unavailable');
            Mail::to($p['email'])->send(new AccountCode($code,$p['purpose']));
        }catch(\Throwable $e){Log::warning('Dar account code delivery failed',['purpose'=>$p['purpose']]);if($p['purpose']!=='reset')$this->fail('تعذر إرسال رمز التحقق. تحقق من إعداد البريد ثم أعد المحاولة.','email');$p['user_id']=null;}}
        $r->session()->put(self::KEY,$p);return $this->present($p);
    }
    public function verify(Request $r,string $stage): array
    {
        $data=$r->validate(['code'=>['required','digits:6']]);$p=$this->pending($r);
        if(!$p||$p['stage']!==$stage)$this->fail('انتهت الجلسة. ابدأ العملية من جديد.');
        if(($p['expires']??0)<=time()||($p['attempts']??5)>=5)$this->fail('انتهت صلاحية الرمز. اطلب رمزًا جديدًا.');
        $key='dar:account:verify:'.hash('sha256',$p['email']);if(RateLimiter::tooManyAttempts($key,20))$this->fail('محاولات كثيرة. حاول لاحقًا.');RateLimiter::hit($key,900);
        $p['attempts']++;$r->session()->put(self::KEY,$p);
        if(!hash_equals($p['hash'],$this->digest($p,(string)$data['code'])))$this->fail('رمز التحقق غير صحيح أو منتهي.');
        return $p;
    }
    public function passwordRules(int $min=8): array {return ['required','string','min:'.$min,'max:72','confirmed',function($a,$v,$fail){if(strlen($v)>72)$fail('كلمة المرور طويلة جدًا.');}];}
}
