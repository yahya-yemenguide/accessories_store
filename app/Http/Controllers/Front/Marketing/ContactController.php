<?php
namespace App\Http\Controllers\Front\Marketing;
use App\Http\Controllers\Controller;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Mail,DB};
final class ContactController extends Controller {
    public function send(Request $r,SalesRules $rules){
        $d=$r->validate(['name'=>'required|string|max:80','phone'=>['required','regex:/^(?:\+967)?[0-9]{9}$/'],'email'=>'nullable|email|max:120','subject'=>'required|in:استفسار عن منتج,استفسار عن طلب,اقتراح أو ملاحظة,موضوع آخر','message'=>'required|string|max:1000']);
        $contact=$rules->setting('marketing.contact',['email'=>'tahakurdi@gmail.com','visible'=>true]);
        $ref=$rules->reference('MSG');
        DB::table('support_tickets')->insert(['ticket_number'=>$ref,'user_id'=>$r->user()?->account_type==='customer'?$r->user()->id:null,'sender_name'=>$d['name'],'sender_phone'=>$d['phone'],'sender_email'=>$d['email']??null,'ticket_type'=>$d['subject']==='اقتراح أو ملاحظة'?'suggestion':'contact','subject'=>$d['subject'],'message'=>$d['message'],'status_id'=>$rules->id('support_tickets','new'),'priority'=>'normal','created_at'=>now(),'updated_at'=>now()]);
        if(($contact['visible']??false)&&!empty($contact['email']))try{Mail::raw("الاسم: ".$d['name']."\nالهاتف: ".$d['phone']."\nالموضوع: ".$d['subject']."\n\n".$d['message'],function($m)use($contact,$d){$m->to($contact['email'])->subject('رسالة من دار الكردي');if(!empty($d['email']))$m->replyTo($d['email']);});}catch(\Throwable $e){report($e);}
        return ['message'=>'تم استلام رسالتك لدى المتجر.','reference'=>$ref];
    }
}
