<?php
namespace App\Http\Requests\Auth;
use Illuminate\Foundation\Http\FormRequest;
class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['identifier'=>['required','string','max:255'],'password'=>['required','string','max:72',function($a,$v,$fail){if(strlen($v)>72)$fail('كلمة المرور طويلة جدًا.');}]]; }
    public function messages(): array { return ['identifier.required'=>'أدخل البريد الإلكتروني أو اسم المستخدم.','password.required'=>'أدخل كلمة المرور.','password.max'=>'كلمة المرور طويلة جدًا.','identifier.max'=>'بيانات الدخول طويلة جدًا.']; }
}
