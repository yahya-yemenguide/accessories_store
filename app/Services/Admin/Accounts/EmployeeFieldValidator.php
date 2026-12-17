<?php

namespace App\Services\Admin\Accounts;

use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;

final class EmployeeFieldValidator
{
    public const FIELDS = ['first','last','username','email','phone'];

    public static function normalized(array $data): array
    {
        foreach (self::FIELDS as $field) {
            if (!isset($data[$field]) || !is_string($data[$field])) continue;
            $value = trim($data[$field]);
            if ($field === 'username' || $field === 'email') $value = mb_strtolower($value);
            if ($field === 'phone') {
                $value = strtr($value, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                $value = preg_replace('/[\s()\-]/u', '', $value);
                if (str_starts_with($value, '00')) $value = '+'.substr($value,2);
            }
            $data[$field] = $value;
        }
        return $data;
    }

    public static function rules(): array
    {
        $name = ['bail','required','string','min:2','max:60',"regex:/^(?=.*\\p{L}.*\\p{L})[\\p{L}][\\p{L}\\p{M} '’\\-]{1,59}$/uD"];
        return [
            'first'=>$name,'last'=>$name,
            'username'=>['bail','required','string','min:3','max:50','regex:/^(?=.*[a-z0-9])[a-z0-9_.-]{3,50}$/D'],
            'email'=>['bail','required','string','email:rfc','regex:/^[^\s@]+@[^\s@]+\.[^\s@]+$/D','max:120'],
            'phone'=>['bail','required','string','regex:/^\+[1-9][0-9]{6,14}$/D',function($attribute,$value,$fail){
                if (!self::validPhone($value)) $fail('رقم الهاتف غير صحيح للدولة المختارة.');
            }],
        ];
    }

    public static function messages(): array
    {
        return [
            'first.required'=>'أدخل الاسم الأول.','last.required'=>'أدخل اسم العائلة.',
            'first.*'=>'الاسم الأول من حرفين إلى 60 حرفًا، دون أرقام أو رموز غير مسموحة.',
            'last.*'=>'اسم العائلة من حرفين إلى 60 حرفًا، دون أرقام أو رموز غير مسموحة.',
            'username.required'=>'أدخل اسم المستخدم.','username.*'=>'اسم المستخدم من 3 إلى 50 رمزًا إنجليزيًا، ويجب أن يحتوي حرفًا أو رقمًا، دون مسافات.',
            'email.required'=>'أدخل البريد الإلكتروني.','email.*'=>'أدخل بريدًا إلكترونيًا صحيحًا لا يتجاوز 120 حرفًا.',
            'phone.required'=>'أدخل رقم الهاتف.','phone.regex'=>'أدخل رقم هاتف صحيحًا مع رمز الدولة.',
            'hire_date.date_format'=>'تاريخ التعيين غير صحيح.',
            'role_id.required'=>'اختر الدور الوظيفي.','role_id.*'=>'اختر دورًا وظيفيًا صالحًا.',
            'password.*'=>'كلمة المرور المؤقتة من 12 إلى 72 حرفًا، وتحتوي حرفًا إنجليزيًا ورقمًا.',
            'password_confirmation.same'=>'تأكيد كلمة المرور غير مطابق.',
        ];
    }

    private static function validPhone(string $phone): bool
    {
        if (!preg_match('/^\+[1-9][0-9]{6,14}$/D',$phone)) return false;
        // Yemen: exactly nine national digits, excluding +967.
        if (str_starts_with($phone,'+967') && strlen($phone)!==13) return false;
        // Optional full numbering-plan library, if already installed. No new dependency.
        if (class_exists(\libphonenumber\PhoneNumberUtil::class)) {
            try {
                $util=\libphonenumber\PhoneNumberUtil::getInstance();
                $parsed=$util->parse($phone,null);
                return $util->isValidNumber($parsed) && in_array($util->getNumberType($parsed),[
                    \libphonenumber\PhoneNumberType::MOBILE,\libphonenumber\PhoneNumberType::FIXED_LINE_OR_MOBILE
                ],true);
            } catch (\Throwable) { return false; }
        }
        // Match the application's offline mobile-number patterns for supported regions.
        $patterns=[
            '967'=>'7[0-378][0-9]{7}', '86'=>'(?:1(?:610[0-9]|740[0-5])[0-9]{6}|1(?:[38][0-9]|4[57]|[59][0-35-9]|6[25-7]|7[0-35-8])[0-9]{8})',
            '966'=>'(?:579[0-8][0-9]{5}|5(?:[013-689][0-9]|7[0-8])[0-9]{6})',
            '971'=>'5[02-68][0-9]{7}', '20'=>'1[0-25][0-9]{8}', '974'=>'[35-7][0-9]{7}',
            '964'=>'7[3-9][0-9]{8}', '7'=>'[679][0-9]{9}', '253'=>'77[0-9]{6}',
            '249'=>'(?:1[0-2]|9[0-3569])[0-9]{7}', '92'=>'3(?:[0-2479][0-9]|3[0-79]|55|64)[0-9]{7}',
        ];
        // Calling codes with unknown plans are checked against international format here;
        // the existing country selector additionally checks the exact local numbering plan.
        foreach($patterns as $dial=>$pattern) {
            if(str_starts_with($phone,'+'.$dial)) return (bool)preg_match('/^'.$pattern.'$/D',substr($phone,strlen((string)$dial)+1));
        }
        $codes=explode(' ','1 7 20 27 30 31 32 33 34 36 39 40 41 43 44 45 46 47 48 49 51 52 53 54 55 56 57 58 60 61 62 63 64 65 66 81 82 84 86 90 91 92 93 94 95 98 211 212 213 216 218 220 221 222 223 224 225 226 227 228 229 230 231 232 233 234 235 236 237 238 239 240 241 242 243 244 245 246 247 248 249 250 251 252 253 254 255 256 257 258 260 261 262 263 264 265 266 267 268 269 290 291 297 298 299 350 351 352 353 354 355 356 357 358 359 370 371 372 373 374 375 376 377 378 380 381 382 383 385 386 387 389 420 421 423 500 501 502 503 504 505 506 507 508 509 590 591 592 593 594 595 596 597 598 599 670 672 673 674 675 676 677 678 679 680 681 682 683 685 686 687 688 689 690 691 692 850 852 853 855 856 880 886 960 961 962 963 964 965 966 967 968 970 971 972 973 974 975 976 977 992 993 994 995 996 998');
        foreach($codes as $code){
            if(!str_starts_with($phone,'+'.$code))continue;
            $length=strlen($phone)-strlen($code)-1;
            return $length>=4 && $length<=15-strlen($code) && ($code!=='1'||$length===10);
        }
        return false;
    }

    public static function duplicate(string $field,string $value,?int $except=null): ?string
    {
        if (!in_array($field,['username','email','phone'],true)) return null;
        $q=DB::table('users');
        if($except!==null)$q->where('id','!=',$except);
        if($field==='phone'){
            $number=substr($value,1);
            $variants=[$number,'00'.$number];
            if(str_starts_with($number,'967')) {
                $national=substr($number,3);
                $variants[]=$national;
                $variants[]='0'.$national;
            }
            // Compare canonical digits even for older formatted or Arabic-digit phone records.
            $q->where(function($phones)use($variants){
                foreach(['phone','phone_alt'] as $column){
                    $expr=$column;
                    foreach(['+',' ','-','(',')'] as $char)$expr="REPLACE($expr, '$char', '')";
                    foreach(['٠١٢٣٤٥٦٧٨٩','۰۱۲۳۴۵۶۷۸۹'] as $alphabet){
                        foreach(preg_split('//u',$alphabet,-1,PREG_SPLIT_NO_EMPTY) as $i=>$digit)$expr="REPLACE($expr, '$digit', '$i')";
                    }
                    $phones->orWhereIn(DB::raw($expr),$variants);
                }
            });
        } else {
            $q->whereRaw('LOWER(TRIM('.$field.')) = ?',[$value]);
        }
        if(!$q->exists())return null;
        return match($field){
            'username'=>'اسم المستخدم مستخدم مسبقًا.',
            'email'=>'البريد الإلكتروني مستخدم مسبقًا.',
            'phone'=>'رقم الهاتف مسجل مسبقًا في النظام.',
        };
    }

    public static function check(array $fields,?int $except=null): array
    {
        $fields=self::normalized($fields);
        $rules=self::rules(); $results=[];
        foreach($fields as $field=>$value){
            $validator=Validator::make([$field=>$value],[$field=>$rules[$field]],self::messages());
            $error=$validator->fails()?$validator->errors()->first($field):self::duplicate($field,$value,$except);
            $results[$field]=['valid'=>$error===null,'message'=>$error??(in_array($field,['username','email','phone'],true)?'صحيح ومتاح':'صحيح')];
        }
        return $results;
    }

    public static function assertAvailable(array $data,?int $except=null): void
    {
        $errors=[];
        foreach(['username','email','phone'] as $field){
            $error=self::duplicate($field,$data[$field],$except);
            if($error!==null)$errors[$field]=$error;
        }
        if($errors)throw ValidationException::withMessages($errors);
    }
}
