<?php
namespace App\Http\Controllers\Admin\Engagement;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Engagement\{ChatService,Media};
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Mail};
use Illuminate\Support\Carbon;

final class EngagementController extends Controller
{
    public function __construct(private AccountManager $accounts,private SalesRules $rules,private ChatService $chat,private Media $media){}
    public function chat(Request $r){$this->accounts->require($r->user(),'chat.view');return $this->chat->adminState($r->user());}
    public function chatAction(Request $r,int $id)
    {
        $d=$r->validate(['action'=>'required|in:send,read,unread,pin,archive,hide,edit,delete','text'=>'nullable|string|max:2000','image'=>'nullable|string|max:2800000','reply_to'=>'nullable|integer','message_id'=>'nullable|integer','value'=>'nullable|boolean']);
        $manage=match($d['action']){'send','edit','delete'=>'chat.reply','pin','archive'=>'chat.manage',default=>null};
        return $this->accounts->write($r,'chat.view',$manage,function($actor)use($r,$id,$d){
            $c=$this->chat->conversation($actor,$id,true,true);
            if($d['action']==='send')$this->chat->send($actor,$c,$d,true);else $this->chat->action($actor,$c,$d,true);
            return $this->chat->adminState($actor);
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
            return $this->chat->adminState($actor);
        });
    }
    public function reviews(Request $r)
    {
        $this->accounts->require($r->user(),'reviews.view');
        $rows=DB::table('reviews as r')->join('users as u','u.id','=','r.user_id')->join('statuses as s','s.id','=','r.status_id')->leftJoin('products as p','p.id','=','r.product_id')->where('s.code','!=','rejected')->orderByDesc('r.id')->limit(500)->get(['r.*','u.name','u.account_type','s.code as state','p.name as product_name']);
        $likes=DB::table('review_likes')->whereIn('review_id',$rows->pluck('id'))->selectRaw('review_id,COUNT(*) as n')->groupBy('review_id')->pluck('n','review_id');
        $own=DB::table('review_likes')->where('user_id',$r->user()->id)->pluck('review_id')->all();
        $state=[];$items=[];$opinions=[];
        foreach($rows as $v){
            if($v->parent_id&&in_array($v->account_type,['admin','employee'],true))continue;
            $x=['id'=>(string)$v->id,'name'=>$v->name,'letter'=>mb_substr($v->name?:'ع',0,1),'stars'=>(int)$v->rating,'text'=>$v->body,'parent'=>$v->parent_id?(string)$v->parent_id:null,'product'=>$v->product_id?(string)$v->product_id:null,'productName'=>$v->product_name,'photo'=>$v->image_path?url('/engagement/reviews/image/'.$v->id):null,'likes'=>max(0,(int)($likes[$v->id]??0)-(int)in_array($v->id,$own))];
            $state[$x['id']]=['hidden'=>$v->state!=='published','pending'=>$v->state==='pending','pinned'=>(bool)$v->is_pinned,'liked'=>in_array($v->id,$own),'replies'=>[]];
            if($v->review_type==='store'&&!$v->parent_id)$opinions[]=$x;else $items[]=$x;
        }
        foreach($rows->reverse() as $v)if($v->parent_id&&isset($state[(string)$v->parent_id])&&in_array($v->account_type,['admin','employee'],true)&&$v->state==='published')$state[(string)$v->parent_id]['replies'][]=['id'=>(string)$v->id,'text'=>$v->body,'photo'=>$v->image_path?url('/engagement/reviews/image/'.$v->id):null,'date'=>Carbon::parse($v->created_at)->format('Y-m-d')];
        return ['items'=>$items,'opinions'=>$opinions,'state'=>$state,'products'=>DB::table('products')->whereNull('deleted_at')->orderBy('name')->get(['id','name'])];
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
        return $this->reviews($r);
    }
    public function tickets(Request $r)
    {
        $this->accounts->require($r->user(),'support.view');
        $rows=DB::table('support_tickets as t')->join('statuses as s','s.id','=','t.status_id')->orderByDesc('t.id')->limit(200)->get(['t.*','s.code as state']);
        $replies=DB::table('support_ticket_replies')->whereIn('ticket_id',$rows->pluck('id'))->orderByDesc('id')->get()->groupBy('ticket_id');
        return ['items'=>$rows->map(function($t)use($replies){$rr=$replies->get($t->id,collect());return ['id'=>(string)$t->id,'ref'=>$t->ticket_number,'name'=>$t->sender_name,'phone'=>$t->sender_phone,'email'=>$t->sender_email,'subject'=>$t->subject,'message'=>$t->message,'type'=>$t->ticket_type,'status'=>$t->state,'at'=>Carbon::parse($t->created_at)->getTimestamp()*1000,'reply'=>$rr->firstWhere('is_internal_note',false)->reply_text??'','note'=>$rr->firstWhere('is_internal_note',true)->reply_text??''];})->all()];
    }
    public function ticketAction(Request $r,int $id)
    {
        $d=$r->validate(['status'=>'required|in:new,review,replied,closed','reply'=>'nullable|string|max:4000','note'=>'nullable|string|max:4000']);
        if($d['status']==='replied'&&!trim($d['reply']??''))abort(422,'اكتبي الرد قبل تغيير الحالة.');
        $result=$this->accounts->write($r,'support.view','support.reply',function($actor)use($r,$id,$d){
            $t=DB::table('support_tickets')->where('id',$id)->lockForUpdate()->first();abort_unless($t,404);
            $send=false;foreach(['reply','note'] as $key){$value=trim($d[$key]??'');if(!$value)continue;$old=DB::table('support_ticket_replies')->where('ticket_id',$id)->where('is_internal_note',$key==='note')->orderByDesc('id')->value('reply_text');if($old===$value)continue;
                DB::table('support_ticket_replies')->insert(['ticket_id'=>$id,'sender_id'=>$actor->id,'reply_text'=>$value,'is_internal_note'=>$key==='note','sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);if($key==='reply')$send=true;
            }
            DB::table('support_tickets')->where('id',$id)->update(['status_id'=>$this->rules->id('support_tickets',$d['status']),'assigned_to'=>$actor->id,'closed_at'=>$d['status']==='closed'?now():null,'updated_at'=>now()]);return ['send'=>$send,'email'=>$t->sender_email,'ref'=>$t->ticket_number];
        });
        $message='تم حفظ الرد والحالة.';if($result['send']&&$result['email']){try{Mail::raw($d['reply'],fn($m)=>$m->to($result['email'])->subject('دار الكردي - '.$result['ref']));$message='تم حفظ الرد وإرساله عبر البريد.';}catch(\Throwable $e){report($e);$message='تم حفظ الرد، لكن تعذر إرساله عبر البريد.';}}
        return $this->tickets($r)+['message'=>$message];
    }
}
