<?php
namespace App\Services\Shared\Engagement;

use App\Models\User;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
    private function visibleMessages(User $u,int $id): \Illuminate\Database\Query\Builder
    {
        return DB::table('messages')->where('conversation_id',$id)->whereNotIn('id',
            DB::table('message_user_states')->where('user_id',$u->id)->select('message_id'));
    }

    // A rolling deployment must keep existing chat available before migrate runs.
    private ?bool $receiptColumns = null;
    private function receiptsAvailable(): bool
    {
        return $this->receiptColumns ??= Schema::hasColumns('conversation_participants',[
            'last_delivered_message_id','last_confirmed_read_message_id',
        ]);
    }

    /** Acknowledge only a visible incoming message belonging to this conversation.
     * Delivery is not inferred from sending or presence, and read receipts never regress.
     * Serialize receipt creation with messages and participant state.
     */
    public function receipt(User $u,object $c,int $message,bool $staff,bool $read=false):void
    {
        if(!$this->receiptsAvailable())return;
        DB::transaction(function()use($u,$c,$message,$staff,$read){
            $locked=$this->conversation($u,(int)$c->id,$staff,true);
            $incoming=$this->visibleMessages($u,(int)$locked->id)->where('id',$message)
                ->whereIn('sender_type',$staff?['customer']:['admin','employee','system'])
                ->whereNull('deleted_for_everyone_at')->exists();
            if(!$incoming)return;
            $key=['conversation_id'=>$locked->id,'user_id'=>$u->id];
            $q=DB::table('conversation_participants')->where($key);
            $row=(clone $q)->lockForUpdate()->first();
            $delivered=max((int)($row->last_delivered_message_id??0),$message);
            $confirmed=max((int)($row->last_confirmed_read_message_id??0),$read?$message:0);
            $values=['last_delivered_message_id'=>$delivered,'last_confirmed_read_message_id'=>$confirmed?:null,'updated_at'=>now()];
            if($row){
                if($delivered>(int)$row->last_delivered_message_id||$confirmed>(int)$row->last_confirmed_read_message_id)$q->update($values);
            }else DB::table('conversation_participants')->insert($key+$values+['joined_at'=>now()]);
        },3);
    }

    /**
     * Receive the latest unseen delivery envelope in each permitted conversation.
     * A receipt is recorded only after a subsequent acknowledgement from the browser.
     * The message body is not rendered or retained outside the conversation.
     */
    public function pendingDeliveries(User $u,bool $staff): array
    {
        if(!$this->receiptsAvailable())return [];
        $query=DB::table('messages as m')->join('conversations as c','c.id','=','m.conversation_id')
            ->whereIn('m.sender_type',$staff?['customer']:['admin','employee','system'])
            ->whereNull('m.deleted_for_everyone_at')
            ->whereNotIn('m.id',DB::table('message_user_states')->where('user_id',$u->id)->select('message_id'))
            ->whereNotExists(function($q)use($u){
                $q->selectRaw('1')->from('conversation_participants as cp')->where('cp.user_id',$u->id)
                    ->whereColumn('cp.conversation_id','m.conversation_id')->whereColumn('cp.last_delivered_message_id','>=','m.id');
            });
        if(!$staff){
            $conversation=$this->customerConversation($u);
            if(!$conversation)return [];
            $query->where('c.id',$conversation->id)->where('c.customer_id',$u->id);
        }
        $ids=$query->groupBy('m.conversation_id')->selectRaw('MAX(m.id) as latest_id')->orderBy('latest_id')->limit(20)->pluck('latest_id');
        return DB::table('messages')->whereIn('id',$ids)->whereNull('deleted_for_everyone_at')->get()
            ->map(fn($m)=>['conversation'=>(string)$m->conversation_id,'id'=>(string)$m->id,
                'text'=>$m->message_body,'type'=>$m->message_type,
                'image'=>$m->attachment_path?url('/engagement/chat/image/'.$m->id):null])->all();
    }

    public function acknowledgeDeliveries(User $u,bool $staff,array $receipts): void
    {
        if(!$this->receiptsAvailable())return;
        $customerConversation=$staff?null:$this->customerConversation($u);
        foreach($receipts as $ack){
            $id=(int)$ack['conversation'];
            if(!$staff&&(!$customerConversation||(int)$customerConversation->id!==$id))continue;
            $c=$staff?DB::table('conversations')->where('id',$id)->first():$customerConversation;
            if($c)$this->receipt($u,$c,(int)$ack['id'],$staff);
        }
    }

    public function history(User $u,object $c,bool $staff,?int $before=null,int $size=50):array
    {
        $query=$this->visibleMessages($u,(int)$c->id);
        if($before!==null)$query->where('id','<',$before);
        $page=$query->orderByDesc('id')->limit($size+1)->get();$hasMore=$page->count()>$size;
        $rows=$page->take($size)->reverse()->values();
        $map=$rows->keyBy('id');
        $replyIds=$rows->pluck('reply_to_id')->filter()->diff($rows->pluck('id'))->unique()->values();
        if($replyIds->isNotEmpty())foreach($this->visibleMessages($u,(int)$c->id)->whereIn('id',$replyIds)->get() as $reply)$map->put($reply->id,$reply);
        $cursors=$this->receiptsAvailable()?DB::table('conversation_participants as cp')->join('users as reader','reader.id','=','cp.user_id')->where('cp.conversation_id',$c->id)
            ->whereIn('reader.account_type',$staff?['customer']:['admin','employee'])
            ->selectRaw('MAX(cp.last_delivered_message_id) as delivered, MAX(cp.last_confirmed_read_message_id) as confirmed')->first():null;
        $cursor=(int)($cursors->confirmed??0);$delivered=max($cursor,(int)($cursors->delivered??0));
        $items=$rows->map(function($m)use($u,$staff,$map,$cursor,$delivered){
            $reply=$map->get($m->reply_to_id);
            $deleted=(bool)$m->deleted_for_everyone_at;$mine=$staff?in_array($m->sender_type,['admin','employee','system'],true):$m->sender_id==$u->id;
            return ['id'=>(string)$m->id,'text'=>$deleted?'':($m->message_body??''),'mine'=>$mine,'read'=>$mine&&(int)$m->id<=$cursor,'delivered'=>$mine&&(int)$m->id<=$delivered,'owned'=>$m->sender_id==$u->id,'deleted'=>$deleted,'edited'=>(bool)$m->edited_at,'automatic'=>$m->sender_type==='system','createdAt'=>Carbon::parse($m->sent_at)->getTimestamp()*1000,'time'=>Carbon::parse($m->sent_at)->timezone('Asia/Aden')->format('H:i'),'image'=>$deleted?null:($m->attachment_path?url('/engagement/chat/image/'.$m->id):null),'reply'=>$deleted||!$reply||$reply->deleted_for_everyone_at?null:mb_substr($reply->message_body??'صورة',0,160)];
        })->all();
        return ['messages'=>$items,'hasMore'=>$hasMore,'before'=>$rows->isNotEmpty()?(string)$rows->first()->id:null,'readThrough'=>(string)$cursor,'deliveredThrough'=>(string)$delivered];
    }

    private function lastSender(User $u): \Illuminate\Database\Query\Builder
    {
        return DB::table('messages as lm')->select('lm.sender_type')->whereColumn('lm.conversation_id','c.id')
            ->whereNull('lm.deleted_for_everyone_at')->whereNotIn('lm.id',DB::table('message_user_states')->where('user_id',$u->id)->select('message_id'))
            ->orderByDesc('lm.id')->limit(1);
    }

    private function inbox(User $u): \Illuminate\Database\Query\Builder
    {
        return DB::table('conversations as c')->join('users as u','u.id','=','c.customer_id')
            ->leftJoin('conversation_participants as cp',function($j)use($u){$j->on('cp.conversation_id','=','c.id')->where('cp.user_id',$u->id);});
    }

    private function unread(User $u): \Illuminate\Database\Query\Builder
    {
        return DB::table('messages as um')->whereColumn('um.conversation_id','c.id')->where('um.sender_type','customer')
            ->whereNull('um.deleted_for_everyone_at')->whereRaw('um.id > COALESCE(cp.last_read_message_id,0)')
            ->whereNotIn('um.id',DB::table('message_user_states')->where('user_id',$u->id)->select('message_id'));
    }

    private function card(User $u,object $c,int $size):array
    {
        $history=$this->history($u,$c,true,null,$size);
        $count=$this->visibleMessages($u,(int)$c->id)->where('sender_type','customer')->whereNull('deleted_for_everyone_at')->where('id','>',(int)($c->last_read_message_id??0))->count();
        return ['id'=>(string)$c->id,'name'=>$c->customer_name?:'عميلة','pinned'=>(bool)($c->is_pinned??false),
            'archived'=>(bool)($c->is_archived??false),'unread'=>$count,'pending'=>$c->last_sender==='customer']+$history;
    }

    public function adminState(User $u,array $options=[]):array
    {
        $filter=$options['filter']??'all';
        $base=$this->inbox($u);
        $allUnread=$this->inbox($u)->where(function($q){$q->whereNull('cp.is_archived')->orWhere('cp.is_archived',false);})
            ->join('messages as unread_message','unread_message.conversation_id','=','c.id')->where('unread_message.sender_type','customer')
            ->whereNull('unread_message.deleted_for_everyone_at')->whereRaw('unread_message.id > COALESCE(cp.last_read_message_id,0)')
            ->whereNotIn('unread_message.id',DB::table('message_user_states')->where('user_id',$u->id)->select('message_id'))->count();
        $q=clone $base;
        if($filter==='archived')$q->where('cp.is_archived',true);
        else $q->where(function($b){$b->whereNull('cp.is_archived')->orWhere('cp.is_archived',false);});
        if($filter==='unread')$q->whereExists($this->unread($u)->selectRaw('1'));
        if(in_array($filter,['pending','replied'],true)){
            $last=$this->lastSender($u);
            $q->whereRaw("COALESCE((".$last->toSql()."), '') ".($filter==='pending'?'=':'!=').' ?',array_merge($last->getBindings(),['customer']));
        }
        if(trim((string)($options['q']??''))!==''){
            $needle='%'.trim($options['q']).'%';
            $q->where(function($b)use($u,$needle){
                $b->where('u.name','like',$needle)->orWhereExists(DB::table('messages as sm')->selectRaw('1')->whereColumn('sm.conversation_id','c.id')
                    ->whereNull('sm.deleted_for_everyone_at')->where('sm.message_body','like',$needle)
                    ->whereNotIn('sm.id',DB::table('message_user_states')->where('user_id',$u->id)->select('message_id')));
            });
        }
        $total=(clone $q)->count();$pages=max(1,(int)ceil($total/20));$page=min($pages,max(1,(int)($options['page']??1)));
        $fields=['c.*','u.name as customer_name','cp.last_read_message_id','cp.is_pinned','cp.is_archived'];
        $rows=$q->select($fields)->selectSub($this->lastSender($u),'last_sender')
            ->orderByRaw('COALESCE(cp.is_pinned,0) DESC')->orderByDesc('c.last_message_at')->orderByDesc('c.id')->forPage($page,20)->get();
        $chats=$rows->map(fn($c)=>$this->card($u,$c,1))->all();
        $active=null;
        if(!empty($options['conversation'])){
            $selected=$base->where('c.id',(int)$options['conversation'])->select($fields)->selectSub($this->lastSender($u),'last_sender')->first();
            if($selected)$active=$this->card($u,$selected,50);
        }
        return $this->templates()+['chats'=>$chats,'activeChat'=>$active,'unread'=>$allUnread,'pagination'=>['page'=>$page,'pages'=>$pages,'total'=>$total,'perPage'=>20]];
    }

    public function customerState(User $u,?int $before=null):array
    {
        $c=$this->customerConversation($u);
        return ['id'=>$c?(string)$c->id:null,'quick'=>$this->templates()['quick']]+($c?$this->history($u,$c,false,$before):['messages'=>[],'hasMore'=>false,'before'=>null]);
    }
    private function notifyCustomer(object $c,int $messageId):void
    {
        DB::table('notifications')->insert([
            'id'=>(string)Str::uuid(),'type'=>'chat','notifiable_type'=>User::class,'notifiable_id'=>$c->customer_id,
            // Do not expose message body in notification previews.
            'data'=>json_encode(['category'=>'messages','title'=>'رد جديد من '.\App\Services\Shared\System\StoreIdentity::current()['name'],'body'=>'لديك رسالة جديدة في محادثتك الخاصة.','conversation_id'=>(int)$c->id,'message_id'=>$messageId],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
            'created_at'=>now(),'updated_at'=>now()
        ]);
    }

    private function markCustomerNotices(User $u,int $conversation,int $last):void
    {
        DB::table('notifications')->where('type','chat')->where('notifiable_type',User::class)
            ->where('notifiable_id',$u->id)->whereNull('read_at')
            ->where('data->conversation_id',$conversation)->where('data->message_id','<=',$last)
            ->update(['read_at'=>now(),'updated_at'=>now()]);
    }

    public function send(User $u,object $c,array $d,bool $staff):void
    {
        $text=trim($d['text']??'');
        $reply=$d['reply_to']??null;if($reply&&!$this->visibleMessages($u,(int)$c->id)->where('id',$reply)->whereNull('deleted_for_everyone_at')->exists())$this->fail('الرسالة المرجعية غير متاحة.');
        $image=$this->media->store($d['image']??null,'engagement');if($text===''&&!$image)$this->fail('اكتبي رسالة أو اختاري صورة.');
        $id=DB::table('messages')->insertGetId(['conversation_id'=>$c->id,'sender_id'=>$u->id,'sender_type'=>$staff?$u->account_type:'customer','reply_to_id'=>$reply,'message_type'=>$image?'image':'text','message_body'=>$text?:null,'attachment_path'=>$image,'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        DB::table('conversations')->where('id',$c->id)->update(['status_id'=>$this->rules->id('conversations',$staff?'open':'pending'),'last_message_at'=>now(),'updated_at'=>now()]);
        if($staff)$this->notifyCustomer($c,(int)$id);
        if(!$staff&&$this->rules->setting('chat.auto_reply_enabled',false)&&$text!==''){
            $t=DB::table('chat_templates')->where('template_type','quick')->where('is_active',true)->where('trigger_text',$text)->first();
            if($t){$autoId=DB::table('messages')->insertGetId(['conversation_id'=>$c->id,'sender_type'=>'system','message_type'=>'text','message_body'=>$t->response_text,'sent_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);$this->notifyCustomer($c,(int)$autoId);}
        }
    }
    public function action(User $u,object $c,array $d,bool $staff):void
    {
        $act=$d['action'];
        if(in_array($act,['read','unread'],true)){
            $q=DB::table('messages')->where('conversation_id',$c->id);
            if(isset($d['read_up_to']))$q->where('id','<=',(int)$d['read_up_to']);
            $last=$q->max('id');
            if($act==='read'){
                $received=$this->visibleMessages($u,(int)$c->id)->whereIn('sender_type',$staff?['customer']:['admin','employee','system'])
                    ->whereNull('deleted_for_everyone_at')->where('id','<=',(int)$last)->max('id');
                if($received)$this->receipt($u,$c,(int)$received,$staff,true);
                if(!$staff&&$last)$this->markCustomerNotices($u,(int)$c->id,(int)$last);
                // Acknowledgement must not move the participant cursor backwards.
                $prior=(int)DB::table('conversation_participants')->where('conversation_id',$c->id)->where('user_id',$u->id)->value('last_read_message_id');
                $last=max($prior,(int)$last)?:null;
            }
            $this->mark($u,$c->id,$last,$act==='unread');return;
        }
        if(in_array($act,['pin','archive'],true)){
            abort_unless($staff,403);DB::table('conversation_participants')->updateOrInsert(['conversation_id'=>$c->id,'user_id'=>$u->id],[$act==='pin'?'is_pinned':'is_archived'=>(bool)($d['value']??false),'joined_at'=>now(),'updated_at'=>now()]);return;
        }
        $m=DB::table('messages')->where('conversation_id',$c->id)->where('id',$d['message_id']??0)->lockForUpdate()->first();abort_unless($m,404);
        if($act==='hide'){DB::table('message_user_states')->updateOrInsert(['message_id'=>$m->id,'user_id'=>$u->id],['hidden_at'=>now(),'updated_at'=>now()]);return;}
        abort_unless($m->sender_id==$u->id&&!$m->deleted_for_everyone_at,403);
        $age=Carbon::parse($m->sent_at)->diffInSeconds(now(),false);abort_unless($age>=0&&$age<($act==='edit'?600:86400),422,'انتهت المهلة المسموحة.');
        if($act==='edit'){$text=trim($d['text']??'');if(!$text)$this->fail('اكتبي الرسالة.');DB::table('messages')->where('id',$m->id)->update(['message_body'=>$text,'edited_at'=>now(),'updated_at'=>now()]);}
        elseif($act==='delete'){
            DB::table('messages')->where('id',$m->id)->update(['deleted_for_everyone_at'=>now(),'message_body'=>null,'updated_at'=>now()]);
            if($staff)DB::table('notifications')->where('type','chat')->where('notifiable_type',User::class)->where('notifiable_id',$c->customer_id)
                ->where('data->conversation_id',(int)$c->id)->where('data->message_id',(int)$m->id)->whereNull('read_at')->update(['read_at'=>now(),'updated_at'=>now()]);
        }
        else abort(422);
    }
}

