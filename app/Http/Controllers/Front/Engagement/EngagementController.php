<?php
namespace App\Http\Controllers\Front\Engagement;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Engagement\{ChatService,ChatPresence,Media};
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EngagementController extends Controller
{
    public function __construct(private ChatService $chat,private SalesRules $rules,private Media $media,private AccountManager $accounts){}
    private function chatCustomer(Request $r): \App\Models\User
    {
        $u=$r->user();
        abort_unless($u,401,'يلزم تسجيل الدخول.');
        abort_unless(app(\App\Services\Front\Auth\CustomerAccess::class)->allowed($u),403);
        return $u;
    }
    public function chat(Request $r){$u=$this->chatCustomer($r);$d=$r->validate(['before'=>'nullable|integer|min:1']);return response()->json($this->chat->customerState($u,isset($d['before'])?(int)$d['before']:null))->header('Cache-Control','private, no-store');}
    public function activity(Request $r,ChatPresence $presence)
    {
        $actor=$this->chatCustomer($r);
        $data=$r->validate(['receipts'=>'sometimes|array|max:20','receipts.*.conversation'=>'required|integer|min:1','receipts.*.id'=>'required|integer|min:1']);
        $presence->activity($actor);
        $this->chat->acknowledgeDeliveries($actor,false,$data['receipts']??[]);
        return response()->json(['deliveries'=>$this->chat->pendingDeliveries($actor,false)])->header('Cache-Control','private, no-store');
    }
    public function presence(Request $r,ChatPresence $presence)
    {
        $u=$this->chatCustomer($r);$d=$r->validate(['typing'=>'required|boolean','stop_typing'=>'sometimes|boolean','delivered_up_to'=>'nullable|integer|min:1','conversation'=>'nullable|integer|min:1']);
        $c=$this->chat->customerConversation($u);
        if(isset($d['conversation']))abort_unless($c&&(int)$c->id===(int)$d['conversation'],404);
        if($c&&!empty($d['delivered_up_to']))$this->chat->receipt($u,$c,(int)$d['delivered_up_to'],false);
        $presence->touch($u,$c,(bool)$d['typing'],(bool)($d['stop_typing']??false));
        return response()->json($presence->forCustomer($c))->header('Cache-Control','private, no-store');
    }
    public function chatAction(Request $r)
    {
        $u=$this->chatCustomer($r);
        $d=$r->validate(['action'=>'required|in:send,read,hide,edit,delete','text'=>'nullable|string|max:2000','image'=>'nullable|string|max:2800000','reply_to'=>'nullable|integer','message_id'=>'nullable|integer','read_up_to'=>'nullable|integer|min:1']);
        return DB::transaction(function()use($u,$d){
            $c=$this->chat->customerConversation($u,$d['action']==='send');abort_unless($c,404);
            $c=$this->chat->conversation($u,$c->id,false,true);
            if($d['action']==='send')$this->chat->send($u,$c,$d,false);else $this->chat->action($u,$c,$d,false);
            return $this->chat->customerState($u);
        },3);
    }
    public function review(Request $r)
    {
        $d=$r->validate(['product_id'=>'nullable|integer|min:1','rating'=>'required|integer|min:1|max:5','text'=>'required|string|max:1000']);
        $u=$r->user();
        if(!empty($d['product_id']))return app(\App\Services\Front\Engagement\ProductReviews::class)->change($u,(int)$d['product_id'],['action'=>'create','rating'=>$d['rating'],'text'=>$d['text']]);
        return DB::transaction(function()use($u,$d){
            DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
            $q=DB::table('reviews')->where('user_id',$u->id)->whereNull('parent_id')->whereNull('product_id')->where('review_type','store');
            abort_if($q->where('status_id','!=',$this->rules->id('reviews','rejected'))->exists(),422,'سبق أن أرسلتِ تقييمًا لهذا العنصر.');
            DB::table('reviews')->insert(['user_id'=>$u->id,'product_id'=>null,'order_item_id'=>null,'review_type'=>'store','rating'=>$d['rating'],'body'=>trim($d['text']),'status_id'=>$this->rules->id('reviews','pending'),'created_at'=>now(),'updated_at'=>now()]);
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
        $reviews=app(\App\Services\Front\Engagement\ProductReviews::class);
        $public=$reviews->publicDepth($v)!==null && (!$v->product_id||$this->rules->catalog->products(true,(int)$v->product_id));
        $u=$r->user();
        $ownPending=$u&&(int)$u->id===(int)$v->user_id&&$v->status_id==$this->rules->id('reviews','pending')&&app(\App\Services\Front\Auth\CustomerAccess::class)->allowed($u);
        if(!$public&&!$ownPending){abort_unless($u,403);$this->accounts->require($u,'reviews.view');}
        return $this->media->response($v->image_path);
    }
}
