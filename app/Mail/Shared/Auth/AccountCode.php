<?php
namespace App\Mail\Shared\Auth;
use Illuminate\Mail\Mailable;
final class AccountCode extends Mailable
{
    public function __construct(public string $otp, public string $purpose) {}
    public function build(): static
    {
        $title=$this->purpose==='reset'?'استعادة كلمة المرور':'تفعيل الحساب';
        return $this->from(config('mail.from.address'),\App\Services\Shared\System\StoreIdentity::current()['name'])->subject(\App\Services\Shared\System\StoreIdentity::current()['name'].' | '.$title)->view('emails.auth.account-code',['code'=>$this->otp,'title'=>$title]);
    }
}
