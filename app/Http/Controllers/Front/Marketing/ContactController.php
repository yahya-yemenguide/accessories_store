<?php
namespace App\Http\Controllers\Front\Marketing;
use App\Http\Controllers\Controller;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
final class ContactController extends Controller {
    public function send(Request $r,SalesRules $rules){
        $d=$r->validate(['name'=>'required|string|max:80','phone'=>['required','regex:/^(?:\+967)?[0-9]{9}$/'],'email'=>'nullable|email|max:120','subject'=>'required|in:استفسار عن منتج,استفسار عن طلب,اقتراح أو ملاحظة,موضوع آخر','message'=>'required|string|max:1000']);
        $contact=$rules->setting('marketing.contact',['email'=>'tahakurdi@gmail.com','visible'=>true]);
        abort_unless(($contact['visible']??true)&&!empty($contact['email']),503,'التواصل بالبريد غير متاح حاليًا.');
        try{Mail::raw("الاسم: ".$d['name']."\nالهاتف: ".$d['phone']."\nالبريد: ".($d['email']??'')."\nالموضوع: ".$d['subject']."\n\n".$d['message'],function($m)use($contact,$d){$m->to($contact['email'])->subject('رسالة من دار الكردي');if(!empty($d['email']))$m->replyTo($d['email']);});}catch(\Throwable $e){report($e);return response()->json(['message'=>'تعذر إرسال الرسالة الآن.'],503);}
        return ['message'=>'تم إرسال رسالتك إلى المتجر.'];
    }
}
