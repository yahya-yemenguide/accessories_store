<?php
namespace App\Http\Controllers\Front\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Shared\Auth\{AccountAccess,AccountCodeFlow,LoginChallenge,LoginSession};
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
final class RegistrationController extends Controller
{
    public function __construct(private AccountCodeFlow $flow,private AccountAccess $access,private LoginChallenge $challenge,private LoginSession $session){}
    public function start(Request $r)
    {
        abort_if($r->user(),409);
        $r->merge(['email'=>mb_strtolower(trim((string)$r->input('email')))]);
        $d=$r->validate(['name'=>['required','string','max:255'],'email'=>['required','email','max:255'],'password'=>$this->flow->passwordRules()]);
        if(User::withTrashed()->whereRaw('LOWER(email) = ?',[$d['email']])->exists())$this->flow->fail('هذا البريد مرتبط بحساب. سجّل الدخول أو استعد كلمة المرور.','email');
        $this->challenge->cancel($r);$r->session()->forget(AccountCodeFlow::KEY);$r->session()->migrate(true);
        return response()->json($this->flow->issue($r,['purpose'=>'register','email'=>$d['email'],'name'=>$d['name'],'password_hash'=>Hash::make($d['password']),'deadline'=>time()+1200]));
    }
    public function verify(Request $r)
    {
        abort_if($r->user(),409);$p=$this->flow->verify($r,'verify');$active=$this->access->statusId('accounts','active');abort_if($active===null,503);
        try{$u=DB::transaction(function()use($p,$active){
            if($p['purpose']==='activate'){
                $u=User::query()->lockForUpdate()->find($p['user_id']);
                if(!$u||$u->account_type!=='customer'||$u->role_id!==null||$u->status_id!==$active||!hash_equals($p['fingerprint'],app(AccountAccess::class)->fingerprint($u)))$this->flow->fail('أعد تسجيل الدخول.');
            }else{
                $u=new User();$u->name=$p['name'];$u->email=$p['email'];$u->password=$p['password_hash'];$u->account_type='customer';$u->role_id=null;$u->status_id=$active;$u->must_change_password=false;
            }
            $u->email_verified_at=now();$u->save();return $u;
        });}catch(UniqueConstraintViolationException $e){$r->session()->forget(AccountCodeFlow::KEY);$this->flow->fail('الحساب موجود بالفعل. سجّل الدخول.','email');}
        $r->session()->forget(AccountCodeFlow::KEY);
        if($u->must_change_password)return response()->json($this->challenge->force($r,$u));
        return $this->session->complete($r,$u);
    }
}
