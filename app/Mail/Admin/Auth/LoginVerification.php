<?php
namespace App\Mail\Admin\Auth;
use Illuminate\Mail\Mailable;

class LoginVerification extends Mailable
{
    public function __construct(private string $otp) {}
    public function build(): static
    {
        return $this->subject('دار الكردي | تأكيد تسجيل الدخول')->view('emails.auth.login-verification',['code'=>$this->otp,'minutes'=>2]);
    }
}
