<?php
namespace App\Http\Controllers\Admin\Engagement;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Engagement\{ChatService,ChatPresence,Media,ReviewThread};
use App\Services\Admin\Engagement\ModerationRead;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

final class EngagementController extends Controller
{
    public function __construct(private AccountManager $accounts,private SalesRules $rules,private ChatService $chat,private Media $media){}
    public function chat(Request $r)
    {
        $this->accounts->require($r->user(),'chat.view');
        $options=$r->validate(['page'=>'nullable|integer|min:1','q'=>'nullable|string|max:200','filter'=>'nullable|in:all,unread,pending,replied,archived','conversation'=>'nullable|integer|min:1','before'=>'nullable|integer|min:1']);
        if(!empty($options['before'])){
            abort_unless(!empty($options['conversation']),422,'المحادثة مطلوبة.');
            $c=$this->chat->conversation($r->user(),(int)$options['conversation'],true);
            return $this->chat->history($r->user(),$c,true,(int)$options['before']);
        }
        return $this->chat->adminState($r->user(),$options);
    }
    public function liveChat(Request $r,int $id)
    {
        $this->accounts->require($r->user(),'chat.view');
        $c=$this->chat->conversation($r->user(),$id,true);
        return response()->json($this->chat->history($r->user(),$c,true)+['id'=>(string)$c->id])->header('Cache-Control','private, no-store');
    }
    public function activity(Request $r,ChatPresence $presence)
    {
        $actor=$r->user();$this->accounts->require($actor,'chat.view');
        $data=$r->validate(['receipts'=>'sometimes|array|max:20','receipts.*.conversation'=>'required|integer|min:1','receipts.*.id'=>'required|integer|min:1']);
        $presence->activity($actor);
        $this->chat->acknowledgeDeliveries($actor,true,$data['receipts']??[]);
        return response()->json(['deliveries'=>$this->chat->pendingDeliveries($actor,true)])->header('Cache-Control','private, no-store');
    }
    public function presence(Request $r,ChatPresence $presence)
    {
        $actor=$r->user();$d=$r->validate(['conversation'=>'nullable|integer|min:1','typing'=>'required|boolean','stop_typing'=>'sometimes|boolean','delivered_up_to'=>'nullable|integer|min:1']);
        $this->accounts->require($actor,'chat.view',$d['typing']?'chat.reply':null);
        $c=!empty($d['conversation'])?$this->chat->conversation($actor,(int)$d['conversation'],true):null;
        if($c&&!empty($d['delivered_up_to']))$this->chat->receipt($actor,$c,(int)$d['delivered_up_to'],true);
        $presence->touch($actor,$c,(bool)$d['typing'],(bool)($d['stop_typing']??false));
        return response()->json($presence->forStaff($c))->header('Cache-Control','private, no-store');
    }
    public function chatAction(Request $r,int $id)
    {
        $d=$r->validate(['action'=>'required|in:send,read,unread,pin,archive,hide,edit,delete','text'=>'nullable|string|max:2000','image'=>'nullable|string|max:2800000','reply_to'=>'nullable|integer','message_id'=>'nullable|integer','value'=>'nullable|boolean','read_up_to'=>'nullable|integer|min:1']);
        $manage=match($d['action']){'send','edit','delete'=>'chat.reply','pin','archive'=>'chat.manage',default=>null};
        return $this->accounts->write($r,'chat.view',$manage,function($actor)use($r,$id,$d){
            $c=$this->chat->conversation($actor,$id,true,true);
            if($d['action']==='send')$this->chat->send($actor,$c,$d,true);else $this->chat->action($actor,$c,$d,true);
            return ['ok'=>true];
        });
    }
    public function chatOrders(Request $r,int $id)
    {
        $this->accounts->require($r->user(),'chat.view');$this->accounts->require($r->user(),'orders.view');
        $c=$this->chat->conversation($r->user(),$id,true);
        return ['orders'=>DB::table('orders as o')->join('statuses as s','s.id','=','o.status_id')->where('o.user_id',$c->customer_id)->orderByDesc('o.id')->limit(20)->get(['o.order_number','o.grand_total','s.name as status'])];
    }
    public function templates(Request $r)
    {
        $d=$r->validate(['auto'=>'required|boolean','quick'=>'present|array|max:50','quick.*'=>'array|size:2','quick.*.0'=>'required|string|max:250','quick.*.1'=>'required|string|max:2000','ready'=>'present|array|max:50','ready.*'=>'required|string|max:2000']);
        return $this->accounts->write($r,'chat.view','chat.manage',function($actor)use($r,$d){
            $this->rules->put('chat.auto_reply_enabled',$d['auto'],$actor,'الرد التلقائي','boolean');
            DB::table('chat_templates')->whereIn('template_type',['quick','ready'])->update(['is_active'=>false,'updated_at'=>now()]);
            foreach(['quick','ready'] as $type)foreach($d[$type] as $i=>$v)
                DB::table('chat_templates')->insert(['template_type'=>$type,'trigger_text'=>$type==='quick'?$v[0]:null,'response_text'=>$type==='quick'?$v[1]:$v,'sort_order'=>$i,'is_active'=>true,'created_by'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);
            return ['ok'=>true];
        });
    }
    public function reviews(Request $r)
    {
        $this->accounts->require($r->user(),'reviews.view');
        return app(ModerationRead::class)->reviews($r);
    }
    public function reviewAction(Request $r,int $id)
    {
        $d=$r->validate(['action'=>'required|in:show,hide,pin,unpin,reject,like,unlike,reply,edit_reply,delete_reply','text'=>'nullable|string|max:2000','image'=>'nullable|string|max:2800000','reply_id'=>'nullable|integer']);
        $this->accounts->write($r,'reviews.view','reviews.moderate',function($actor)use($r,$id,$d){
            $x=DB::table('reviews')->where('id',$id)->lockForUpdate()->first();abort_unless($x,404);
            $action=$d['action'];
            if(in_array($action,['show','hide','reject'],true)){
                $code=['show'=>'published','hide'=>'hidden','reject'=>'rejected'][$action];
                DB::table('reviews')->where('id',$id)->update(['status_id'=>$this->rules->id('reviews',$code),'is_pinned'=>false,'moderated_by'=>$actor->id,'moderated_at'=>now(),'updated_at'=>now()]);
            }elseif(in_array($action,['pin','unpin'],true)){
                abort_unless($x->status_id==$this->rules->id('reviews','published'),422);
                DB::table('reviews')->where('id',$id)->update(['is_pinned'=>$action==='pin','updated_at'=>now()]);
            }elseif($action==='like')DB::table('review_likes')->insertOrIgnore(['review_id'=>$id,'user_id'=>$actor->id,'created_at'=>now()]);
            elseif($action==='unlike')DB::table('review_likes')->where('review_id',$id)->where('user_id',$actor->id)->delete();
            else{
                $text=trim($d['text']??'');$img=$d['image']??null;
                if($action==='reply'){
                    app(ReviewThread::class)->assertReplyable($x);
                    $path=$this->media->store($img,'engagement');abort_unless($text||$path,422,'اكتبي الرد.');
                    DB::table('reviews')->insert(['user_id'=>$actor->id,'product_id'=>$x->product_id,'parent_id'=>$id,'review_type'=>'reply','body'=>$text,'image_path'=>$path,'status_id'=>$this->rules->id('reviews','published'),'created_at'=>now(),'updated_at'=>now()]);
                }else{
                    $reply=DB::table('reviews')->where('id',$d['reply_id']??0)->where('parent_id',$id)->where('user_id',$actor->id)->first();abort_unless($reply,403);
                    if($action==='delete_reply')DB::table('reviews')->where('id',$reply->id)->update(['status_id'=>$this->rules->id('reviews','rejected'),'updated_at'=>now()]);
                    else{$path=$img&&str_starts_with($img,'data:')?$this->media->store($img,'engagement'):($img?$reply->image_path:null);abort_unless($text||$path,422);DB::table('reviews')->where('id',$reply->id)->update(['body'=>$text,'image_path'=>$path,'edited_at'=>now(),'updated_at'=>now()]);}
                }
            }
            $this->rules->audit($r,$actor,'engagement.review','reviews',$id,'إدارة التقييمات');
        });
        return ['ok'=>true];
    }
    public function tickets(Request $r)
    {
        abort(410,'تم توحيد التواصل في المحادثات.');
    }
    public function ticketAction(Request $r,int $id)
    {
        abort(410,'تم توحيد التواصل في المحادثات.');
    }
}

