<?php
namespace App\Http\Requests\Admin\Store;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class StorePayloadRequest
{
    public static function category(Request $r): array
    {
        return $r->validate([
            'name'=>['required','string','max:255'],'description'=>['nullable','string','max:2000'],
            'cover'=>['nullable','image','mimes:jpeg,jpg,png,webp','max:8192'],
            'remove_cover'=>['nullable','boolean'],
        ],self::messages());
    }

    public static function product(Request $r): array
    {
        // Multipart for real files; validate the JSON fields separately, never trust file paths.
        $raw=$r->input('payload');
        if(!is_string($raw)||strlen($raw)>100000)throw ValidationException::withMessages(['payload'=>'بيانات المنتج غير صالحة.']);
        $payload=json_decode($raw,true);
        if(!is_array($payload))throw ValidationException::withMessages(['payload'=>'بيانات المنتج غير صالحة.']);
        $r->validate(['uploads'=>'nullable|array|max:35','uploads.*'=>'required|image|mimes:jpeg,jpg,png,webp|max:8192'],self::messages());
        return Validator::make($payload,[
            'name'=>'required|string|max:255','cat'=>'required|integer|min:1','description'=>'required|string|max:10000',
            'material'=>'nullable|string|max:255','specs'=>'nullable|string|max:6000',
            'cost'=>'required|numeric|min:0|max:999999999999.99','price'=>'required|numeric|gt:0|max:999999999999.99',
            'active'=>'required|boolean','featured'=>'required|boolean','limit'=>'nullable|integer|min:0|max:100000000',
            'main'=>'required|array:id,upload','main.id'=>'nullable|integer|min:1','main.upload'=>'nullable|string|max:60',
            'extra'=>'present|array|max:10','extra.*'=>'array:id,upload','extra.*.id'=>'nullable|integer|min:1','extra.*.upload'=>'nullable|string|max:60',
            'variants'=>'required|array|min:1|max:24','variants.*'=>'array:id,color,size,qty,expected,image',
            'variants.*.id'=>'nullable|integer|min:1','variants.*.color'=>'nullable|string|max:80','variants.*.size'=>'nullable|string|max:80',
            'variants.*.qty'=>'required|integer|min:0|max:100000000','variants.*.expected'=>'nullable|integer|min:0|max:100000000',
            'variants.*.image'=>'nullable|array:id,upload','variants.*.image.id'=>'nullable|integer|min:1','variants.*.image.upload'=>'nullable|string|max:60',
        ],self::messages())->validate();
    }

    public static function movement(Request $r): array
    {
        return $r->validate(['variant_id'=>'required|integer|min:1','op'=>'required|in:add,subtract,set',
            'qty'=>'required|integer|min:0|max:100000000','limit'=>'required|integer|min:0|max:100000000',
            'reason'=>'required|string|max:1000','expected'=>'required|integer|min:0|max:100000000'],self::messages());
    }

    private static function messages(): array
    {
        return ['required'=>'أكمل الحقول المطلوبة.','image'=>'الملف ليس صورة صالحة.','mimes'=>'الصيغ المسموحة JPG وPNG وWEBP.',
            'uploads.*.max'=>'حجم الصورة لا يتجاوز 8 ميجابايت.','cover.max'=>'حجم الصورة لا يتجاوز 8 ميجابايت.',
            'numeric'=>'أدخل قيمة رقمية صحيحة.','integer'=>'أدخل عددًا صحيحًا.','min'=>'القيمة أقل من الحد المسموح.',
            'max'=>'القيمة تتجاوز الحد المسموح.','gt'=>'سعر البيع يجب أن يكون أكبر من صفر.','boolean'=>'القيمة غير صالحة.'];
    }
}
