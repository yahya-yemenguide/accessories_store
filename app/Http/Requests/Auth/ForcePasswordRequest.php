<?php
namespace App\Http\Requests\Auth;
use Illuminate\Foundation\Http\FormRequest;

final class ForcePasswordRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['password'=>['required','string','min:12','max:72','confirmed',function($a,$v,$fail){if(strlen($v)>72)$fail('كلمة المرور تتجاوز 72 بايت.');}]];
    }
    public function messages(): array { return ['password.min'=>'اختر 12 حرفًا على الأقل.','password.confirmed'=>'كلمتا المرور غير متطابقتين.']; }
}
