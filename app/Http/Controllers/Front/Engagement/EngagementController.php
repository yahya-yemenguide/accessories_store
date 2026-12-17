<?php
namespace App\Http\Controllers\Front\Engagement;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Engagement\{ChatService,Media};
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EngagementController extends Controller
{
    public function __construct(private ChatService $chat,private SalesRules $rules,private Media $media,private AccountManager $accounts){}
    public function chat(Request $r){return $this->chat->customerState($r->user());}
    public function chatAction(Request $r)
    {
        $d=$r->validate(['action'=>'required|in:send,read,hide,edit,delete','text'=>'nullable|string|max:2000','image'=>'nullable|string|max:2800000','reply_to'=>'nullable|integer','message_id'=>'nullable|integer']);
        return DB::transaction(function()use($r,$d){
            $u=$r->user();$c=$this->chat->customerConversation($u,$d['action']==='send');abort_unless($c,404);
            $c=$this->chat->conversation($u,$c->id,false,true);
            if($d['action']==='send')$this->chat->send($u,$c,$d,false);else $this->chat->action($u,$c,$d,false);
            return $this->chat->customerState($u);
        },3);
    }
    public function review(Request $r)
    {
        $d=$r->validate(['product_id'=>'nullable|integer','rating'=>'required|integer|min:1|max:5','text'=>'required|string|max:1000']);
        $u=$r->user();return DB::transaction(function()use($u,$d){
            DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
            $p=$d['product_id']??null;$item=null;
            if($p){
                $item=DB::table('order_items as i')->join('orders as o','o.id','=','i.order_id')->join('product_variants as v','v.id','=','i.variant_id')->where('o.user_id',$u->id)->where('o.status_id',$this->rules->id('orders','delivered'))->where('v.product_id',$p)->orderByDesc('i.id')->value('i.id');
                abort_unless($item,422,'يتاح تقييم المنتج بعد استلامه.');
            }
            $q=DB::table('reviews')->where('user_id',$u->id)->whereNull('parent_id');$p?$q->where('product_id',$p):$q->whereNull('product_id')->where('review_type','store');
            abort_if($q->where('status_id','!=',$this->rules->id('reviews','rejected'))->exists(),422,'سبق أن أرسلتِ تقييمًا لهذا العنصر.');
            DB::table('reviews')->insert(['user_id'=>$u->id,'product_id'=>$p,'order_item_id'=>$item,'review_type'=>$p?'product':'store','rating'=>$d['rating'],'body'=>trim($d['text']),'status_id'=>$this->rules->id('reviews','pending'),'created_at'=>now(),'updated_at'=>now()]);
            return ['message'=>'تم إرسال تقييمكِ للمراجعة.'];
        });
    }
    public function chatImage(Request $r,int $id)
    {
        $m=DB::table('messages as m')->join('conversations as c','c.id','=','m.conversation_id')->where('m.id',$id)->whereNull('m.deleted_for_everyone_at')->first(['m.attachment_path','c.customer_id']);abort_unless($m&&$m->attachment_path,404);
        $u=$r->user();abort_unless($u,403);if($u->id!=$m->customer_id)$this->accounts->require($u,'chat.view');else abort_unless(app(\App\Services\Front\Auth\CustomerAccess::class)->allowed($u),403);
        return $this->media->response($m->attachment_path);
    }
    public function reviewImage(Request $r,int $id)
    {
        $v=DB::table('reviews')->where('id',$id)->first();abort_unless($v&&$v->image_path,404);
        if($v->status_id!=$this->rules->id('reviews','published')){abort_unless($r->user(),403);$this->accounts->require($r->user(),'reviews.view');}
        return $this->media->response($v->image_path);
    }
}
