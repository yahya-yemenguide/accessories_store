<?php
namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\VerifyLoginRequest;
use App\Services\Admin\Auth\LoginVerificationService;
use App\Services\Shared\Auth\{AccountAccess,LoginChallenge,LoginSession,LoginAudit};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class VerificationController extends Controller
{
    public function __construct(private AccountAccess $access, private LoginChallenge $challenge, private LoginVerificationService $verification, private LoginSession $session, private LoginAudit $audit) {}
    private function fail(string $message,string $field='code'): never { throw ValidationException::withMessages([$field=>$message]); }
    public function verify(VerifyLoginRequest $r)
    {
        $pending=$this->challenge->pending($r);
        if(!$pending||$pending[0]['stage']!=='login-verify') return response()->json(['stage'=>'expired','message'=>'انتهت جلسة التحقق.'],422);
        [$p,$u]=$pending;
        abort_unless($this->access->staff($u),403);
        if(!$this->verification->verify($p,$u,(string)$r->input('code'))) { $this->audit->write($r,'auth.login_otp','failed',$u); $this->fail('الرمز غير صحيح أو منتهي. اطلب رمزًا جديدًا عند الحاجة.','code'); }
        $r->session()->forget('dar.login.pending');
        $u->refresh();
        if(!$this->access->active($u)||!hash_equals($p['fingerprint'],$this->access->fingerprint($u))) $this->fail('أعد تسجيل الدخول.','code');
        if(!$u->email_verified_at) { $u->email_verified_at=now(); $u->save(); }
        if($u->must_change_password) return response()->json($this->challenge->force($r,$u));
        return $this->session->complete($r,$u);
    }
    public function resend(Request $r)
    {
        $pending=$this->challenge->pending($r);
        if(!$pending||$pending[0]['stage']!=='login-verify') return response()->json(['stage'=>'expired','message'=>'انتهت جلسة التحقق.'],422);
        [$p,$u]=$pending;
        abort_unless($this->access->staff($u),403);
        if(time()<$p['resend_at']) return response()->json(['message'=>'انتظر حتى انتهاء عداد إعادة الإرسال.','retry_after'=>$p['resend_at']-time()],429);
        return response()->json($this->verification->issue($r,$u,$p['deadline']));
    }
}
