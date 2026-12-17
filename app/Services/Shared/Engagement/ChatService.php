<?php
namespace App\Services\Shared\Engagement;

use App\Models\User;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class ChatService
{
    public function __construct(private SalesRules $rules,private Media $media){}
    private function fail(string $m):never {throw ValidationException::withMessages(['chat'=>$m]);}
    public function templates():array
    {
        $rows=DB::table('chat_templates')->where('is_active',true)->orderBy('sort_order')->orderBy('id')->get();
        return ['auto'=>(bool)$this->rules->setting('chat.auto_reply_enabled',false),'quick'=>$rows->where('template_type','quick')->map(fn($t)=>[$t->trigger_text,$t->response_text])->values()->all(),'ready'=>$rows->where('template_type','ready')->pluck('response_text')->values()->all()];
    }
    public function conversation(User $u,?int $id,bool $staff,bool $lock=false):object
    {
        $q=DB::table('conversations');if(!$staff)$q->where('customer_id',$u->id);
        if($id)$q->where('id',$id);else $q->whereNull('order_id')->orderByDesc('id');
        if($lock)$q->lockForUpdate();
        $c=$q->first();abort_unless($c,404,'المحادثة غير موجودة.');return $c;
    }
    public function customerConversation(User $u,bool $create=false):?object
    {
        $q=DB::table('conversations')->where('customer_id',$u->id)->whereNull('order_id')->orderByDesc('id');
        $c=$q->first();
        if(!$c&&$create){
            DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
            $c=$q->first();if(!$c){$id=DB::table('conversations')->insertGetId(['customer_id'=>$u->id,'status_id'=>$this->rules->id('conversations','open'),'created_at'=>now(),'updated_at'=>now()]);$c=DB::table('conversations')->where('id',$id)->first();}
        }return $c;
    }
    public function mark(User $u,int $id,?int $last,bool $unread=false):void
    {
        DB::table('conversation_participants')->updateOrInsert(['conversation_id'=>$id,'user_id'=>$u->id],['last_read_message_id'=>$unread?null:$last,'last_read_at'=>$unread?null:now(),'joined_at'=>now(),'updated_at'=>now()]);
    }
    public function messages(User $u,object $c,bool $staff):array
    {
        $hidden=DB::table('message_user_states')->where('user_id',$u->id)->pluck('message_id');
        $rows=DB::table('messages')->where('conversation_id',$c->id)->whereNotIn('id',$hidden)->orderByDesc('id')->limit(200)->get()->reverse()->values();
        $map=$rows->keyBy('id');
        return $rows->map(function($m)use($u,$staff,$map){
            $reply=$map->get($m->reply_to_id);
            $deleted=(bool)$m->deleted_for_everyone_at;$mine=$staff?in_array($m->sender_type,['admin','employee','system'],true):$m->sender_id==$u->id;
            return ['id'=>(string)$m->id,'text'=>$deleted?'':($m->message_body??''),'mine'=>$mine,'owned'=>$m->sender_id==$u->id,'deleted'=>$deleted,'edited'=>(bool)$m->edited_at,'automatic'=>$m->sender_type==='system','createdAt'=>Carbon::parse($m->sent_at)->getTimestamp()*1000,'time'=>Carbon::parse($m->sent_at)->timezone('Asia/Aden')->format('H:i'),'image'=>$deleted?null:($m->attachment_path?url('/engagement/chat/image/'.$m->id):null),'reply'=>$deleted||!$reply||$reply->deleted_for_everyone_at?null:mb_substr($reply->message_body??'صورة',0,160)];
        })->all();
    }
    public function adminState(User $u):array
    {
        $rows=DB::table('conversations as c')->join('users as u','u.id','=','c.customer_id')->orderByDesc('c.last_message_at')->limit(200)->get(['c.*','u.name as customer_name']);
        $parts=DB::table('conversation_participants')->where('user_id',$u->id)->whereIn('conversation_id',$rows->pluck('id'))->get()->keyBy('conversation_id');
        $chats=$rows->map(function($c)use($u,$parts){$p=$parts->get($c->id);$messages=$this->messages($u,$c,true);
            $count=DB::table('messages')->where('conversation_id',$c->id)->where('sender_type','customer')->whereNull('deleted_for_everyone_at')->where('id','>',(int)($p->last_read_message_id??0))->count();
            return ['id'=>(string)$c->id,'name'=>$c->customer_name?:'عميلة','pinned'=>(bool)($p->is_pinned??false),'archived'=>(bool)($p->is_archived??false),'unread'=>$count,'messages'=>$messages];})->all();
        return $this->templates()+['chats'=>$chats];
    }
    public function customerState(User $u):array
    {
        $c=$this->customerConversation($u);return ['id'=>$c?(string)$c->id:null,'messages'=>$c?$this->messages($u,$c,false):[],'quick'=>$this->templates()['quick']];
    }
    public function send(User $u,object $c,array $d,bool $staff):void
    {
        $text=trim($d['text']??'');$image=$this->media->store($d['image']??null,'engagement');if($text===''&&!$image)$this->fail('اكتبي رسالة أو اختاري صورة.');
        $reply=$d['reply_to']??null;if($reply&&!DB::table('messages')->where('conversation_id',$c->id)->where('id',$reply)->whereNull('deleted_for_everyone_at')->exists())$this->fail('الرسالة المرجعية غير متاحة.');
        $id=DB::table('messages')->insertGetId(['conversation_id'=>$c->id,'sender_id'=>$u->id,'sender_type'=>$staff?$u->account_type:'customer','reply_to_id'=>$reply,'message_type'=>$image?'image':'text','message_body'=>$text?:null,'attachment_path'=>$image,'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        DB::table('conversations')->where('id',$c->id)->update(['status_id'=>$this->rules->id('conversations',$staff?'open':'pending'),'last_message_at'=>now(),'updated_at'=>now()]);
        $this->mark($u,$c->id,$id);
        if(!$staff&&$this->rules->setting('chat.auto_reply_enabled',false)&&$text!==''){
            $t=DB::table('chat_templates')->where('template_type','quick')->where('is_active',true)->where('trigger_text',$text)->first();
            if($t)DB::table('messages')->insert(['conversation_id'=>$c->id,'sender_type'=>'system','message_type'=>'text','message_body'=>$t->response_text,'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        }
    }
    public function action(User $u,object $c,array $d,bool $staff):void
    {
        $act=$d['action'];
        if(in_array($act,['read','unread'],true)){$last=DB::table('messages')->where('conversation_id',$c->id)->max('id');$this->mark($u,$c->id,$last,$act==='unread');return;}
        if(in_array($act,['pin','archive'],true)){
            abort_unless($staff,403);DB::table('conversation_participants')->updateOrInsert(['conversation_id'=>$c->id,'user_id'=>$u->id],[$act==='pin'?'is_pinned':'is_archived'=>(bool)($d['value']??false),'joined_at'=>now(),'updated_at'=>now()]);return;
        }
        $m=DB::table('messages')->where('conversation_id',$c->id)->where('id',$d['message_id']??0)->lockForUpdate()->first();abort_unless($m,404);
        if($act==='hide'){DB::table('message_user_states')->updateOrInsert(['message_id'=>$m->id,'user_id'=>$u->id],['hidden_at'=>now(),'updated_at'=>now()]);return;}
        abort_unless($m->sender_id==$u->id&&!$m->deleted_for_everyone_at,403);
        $age=Carbon::parse($m->sent_at)->diffInSeconds(now(),false);abort_unless($age>=0&&$age<($act==='edit'?600:86400),422,'انتهت المهلة المسموحة.');
        if($act==='edit'){$text=trim($d['text']??'');if(!$text)$this->fail('اكتبي الرسالة.');DB::table('messages')->where('id',$m->id)->update(['message_body'=>$text,'edited_at'=>now(),'updated_at'=>now()]);}
        elseif($act==='delete')DB::table('messages')->where('id',$m->id)->update(['deleted_for_everyone_at'=>now(),'message_body'=>null,'updated_at'=>now()]);
        else abort(422);
    }
}
