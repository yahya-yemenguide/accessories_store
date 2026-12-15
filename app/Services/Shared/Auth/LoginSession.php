<?php
namespace App\Services\Shared\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class LoginSession
{
    public function __construct(private AccountAccess $access, private LoginChallenge $challenge, private LoginAudit $audit) {}
    private function fail(string $message): never { throw ValidationException::withMessages(['identifier'=>$message]); }
    public function complete(Request $r,User $u)
    {
        if(!$this->access->active($u)||$u->must_change_password||!$u->email_verified_at) $this->fail('لا يمكن متابعة تسجيل الدخول.');
        $intended=$r->session()->pull('dar.login.intended');
        $r->session()->forget('dar.login.pending');
        $u->last_login_at=now(); $u->save();
        Auth::login($u,false); $r->session()->regenerate(true);
        $r->session()->put('dar.login.fingerprint',$this->access->fingerprint($u));
        $this->audit->write($r,'auth.login','success',$u);
        return response()->json(['stage'=>'done','redirect'=>$this->access->destination($u,is_array($intended)?$intended:null)]);
    }
    public function logout(Request $r)
    {
        $u=$r->user(); $this->challenge->cancel($r);
        if($u) $this->audit->write($r,'auth.logout','success',$u);
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return $r->expectsJson()?response()->json(['redirect'=>route('front.account')]):redirect()->route('front.account');
    }
}
