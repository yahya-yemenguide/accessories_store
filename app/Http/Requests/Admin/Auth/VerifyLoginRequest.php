<?php
namespace App\Http\Requests\Admin\Auth;
use Illuminate\Foundation\Http\FormRequest;

final class VerifyLoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['code'=>'required|digits:6']; }
    public function messages(): array { return ['code.required'=>'أدخل رمز التحقق.','code.digits'=>'أدخل ستة أرقام.']; }
}
