<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Shared\Auth\{AccountAccess,AccountCodeFlow,LoginAudit,LoginChallenge,LoginSession};
use App\Services\Admin\Auth\LoginVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash,RateLimiter};
use Illuminate\Validation\ValidationException;

final class LoginController extends Controller
{
    public function __construct(private AccountAccess $access,private LoginChallenge $challenge,private LoginAudit $audit,private LoginVerificationService $verification,private LoginSession $session) {}
    private function fail(string $message,string $field='identifier'): never { throw ValidationException::withMessages([$field=>$message]); }
    public function page(Request $r)
    {
        if($r->user()) return redirect()->to($this->access->destination($r->user()));
        $pending=$this->challenge->pending($r);
        $flow=app(AccountCodeFlow::class);
        $accountPending=$flow->pending($r);
        $state=$pending?$this->challenge->presentation(...$pending):($accountPending?$flow->present($accountPending):['stage'=>'login']);
        return response()->view('front.auth.index',['loginState'=>$state]);
    }
    public function login(LoginRequest $r)
    {
        if($r->user()) return response()->json(['stage'=>'done','redirect'=>$this->access->destination($r->user())]);
        $data=$r->validated(); $id=mb_strtolower(trim($data['identifier']));
        $key='dar:login:'.hash('sha256',$id.'|'.$r->ip()); $ip='dar:login:ip:'.hash('sha256',(string)$r->ip());
        if(RateLimiter::tooManyAttempts($key,5)||RateLimiter::tooManyAttempts($ip,30)) return response()->json(['message'=>'محاولات كثيرة، أعد المحاولة بعد دقيقة.'],429);
        RateLimiter::hit($key,60); RateLimiter::hit($ip,60);
        $field=str_contains($id,'@')?'email':'username';
        $u=User::whereRaw('LOWER('.$field.') = ?',[$id])->first();
        // Constant fallback bcrypt check for unknown identities; no account enumeration.
        try { $valid=Hash::check($data['password'],$u?->getAuthPassword()??'$2y$12$l1Cs2WKbaethyHAiMXKP9uGsKNW/dH89L1I.L1AE4sjuiVFUt4nSO'); } catch(\RuntimeException $e) { $valid=false; }
        if(!$u||!$valid) { $this->audit->write($r,'auth.login','failed'); $this->fail('بيانات تسجيل الدخول غير صحيحة.'); }
        // Existing customers with a valid password may complete missing email verification.
        if($u->account_type==='customer' && $u->role_id===null && !$u->email_verified_at && $u->status_id!==null && $u->status_id===$this->access->statusId('accounts','active')) {
            $this->challenge->cancel($r);$r->session()->forget(AccountCodeFlow::KEY);$r->session()->migrate(true);
            return response()->json(app(AccountCodeFlow::class)->issue($r,['purpose'=>'activate','email'=>$u->email,'user_id'=>$u->id,'fingerprint'=>$this->access->fingerprint($u),'deadline'=>time()+1200]));
        }
        if(!$this->access->active($u)) { $this->audit->write($r,'auth.login','denied',$u); return response()->json(['stage'=>'suspended','message'=>'الحساب غير متاح للدخول.'],403); }
        $this->challenge->cancel($r); $r->session()->forget(AccountCodeFlow::KEY); $r->session()->migrate(true);
        if($this->access->staff($u)) return response()->json($this->verification->issue($r,$u));
        if($u->must_change_password) return response()->json($this->challenge->force($r,$u));
        return $this->session->complete($r,$u);
    }
    public function cancel(Request $r)
    {
        $this->challenge->cancel($r); $r->session()->forget(AccountCodeFlow::KEY); return response()->json(['stage'=>'login']);
    }
    public function logout(Request $r)
    {
        return $this->session->logout($r);
    }
}
