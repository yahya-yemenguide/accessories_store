<?php
namespace App\Services\Shared\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\ValidationException;

final class FirstPasswordService
{
    public function __construct(private AccountAccess $access, private LoginChallenge $challenge, private LoginAudit $audit, private LoginSession $session) {}
    private function fail(string $message,string $field='password'): never { throw ValidationException::withMessages([$field=>$message]); }
    public function change(Request $r, string $area)
    {
        $pending=$this->challenge->pending($r);
        if(!$pending||$pending[0]['stage']!=='force-password') return response()->json(['stage'=>'expired','message'=>'انتهت جلسة تغيير كلمة المرور.'],422);
        [$p,$u]=$pending;
        abort_unless(($this->access->staff($u)?'admin':'front') === $area,403);
        $u=DB::transaction(function() use($p,$u,$r){
            $fresh=User::query()->lockForUpdate()->findOrFail($u->id);
            if(!$this->access->active($fresh)||!$fresh->must_change_password||!hash_equals($p['fingerprint'],$this->access->fingerprint($fresh))) $this->fail('أعد تسجيل الدخول.','password');
            if(Hash::check($r->input('password'),$fresh->getAuthPassword())) $this->fail('اختر كلمة مرور مختلفة عن المؤقتة.','password');
            $fresh->password=Hash::make($r->input('password')); $fresh->must_change_password=false; $fresh->remember_token=null; $fresh->save();
            return $fresh;
        });
        $this->audit->write($r,'auth.first_password','success',$u);
        return $this->session->complete($r,$u);
    }
}
