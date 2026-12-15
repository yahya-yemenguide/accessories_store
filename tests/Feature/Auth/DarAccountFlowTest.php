<?php
namespace Tests\Feature\Auth;
use App\Mail\Shared\Auth\AccountCode;
use App\Models\User;
use Illuminate\Support\Facades\{Hash,Mail};
final class DarAccountFlowTest extends DarUnifiedLoginTest
{
    private function code(string $purpose): string
    {
        $code=null;Mail::assertSent(AccountCode::class,function($mail)use(&$code,$purpose){if($mail->purpose!==$purpose)return false;$code=$mail->otp;return true;});return $code;
    }
    public function test_registration_verifies_email_and_logs_in(): void
    {
        $this->postJson(route('auth.register'),['name'=>'Customer','email'=>'new@example.test','password'=>'Testing-2026!','password_confirmation'=>'Testing-2026!','account_type'=>'admin','role_id'=>1])->assertOk()->assertJsonPath('stage','verify');
        $this->assertGuest();$this->assertNull(User::where('email','new@example.test')->first());$code=$this->code('register');
        $this->postJson(route('auth.register.verify'),['code'=>$code==='111111'?'222222':'111111'])->assertUnprocessable();
        $this->postJson(route('auth.register.verify'),['code'=>$code])->assertOk()->assertJsonPath('stage','done');
        $u=User::where('email','new@example.test')->firstOrFail();$this->assertAuthenticatedAs($u);$this->assertSame('customer',$u->account_type);$this->assertNull($u->role_id);$this->assertTrue(Hash::check('Testing-2026!',$u->password));
    }
    public function test_recovery_requires_code_and_accepts_new_password(): void
    {
        $u=new User();$u->name='Old';$u->email='old@example.test';$u->password=Hash::make('Testing-2026!');$u->account_type='customer';$u->status_id=1;$u->email_verified_at=now();$u->save();
        $data=['password'=>'Changed-2026!','password_confirmation'=>'Changed-2026!'];
        $this->postJson(route('auth.recovery.reset'),$data)->assertUnprocessable();
        $this->postJson(route('auth.recovery.start'),['email'=>$u->email])->assertOk()->assertJsonPath('stage','reset-verify');
        $this->postJson(route('auth.recovery.verify'),['code'=>$this->code('reset')])->assertOk()->assertJsonPath('stage','reset');
        $this->postJson(route('auth.recovery.reset'),$data)->assertOk()->assertJsonPath('stage','login');$this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'Changed-2026!'])->assertOk()->assertJsonPath('stage','done');$this->assertAuthenticatedAs($u);
    }
}
