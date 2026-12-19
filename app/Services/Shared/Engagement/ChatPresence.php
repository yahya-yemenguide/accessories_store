<?php
namespace App\Services\Shared\Engagement;

use App\Models\User;
use App\Services\Admin\Auth\AdminAccess;
use App\Services\Front\Auth\CustomerAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB,Schema};

/** Temporary chat activity; no message content or user-supplied identity is stored. */
final class ChatPresence
{
    public function touch(User $actor, ?object $conversation, bool $typing): void
    {
        if(!Schema::hasTable('chat_presence'))return;
        $now=now();
        DB::table('chat_presence')->upsert([[
            'user_id'=>$actor->id,
            'last_seen_at'=>$now,
            'typing_conversation_id'=>$typing&&$conversation?$conversation->id:null,
            'typing_until'=>$typing&&$conversation?$now->copy()->addSeconds(7):null,
        ]],['user_id'],['last_seen_at','typing_conversation_id','typing_until']);
    }

    private function summarize($rows, ?object $conversation): array
    {
        $now=now();$last=$rows->max('last_seen_at');
        $online=$last!==null&&Carbon::parse($last)->gte($now->copy()->subSeconds(18));
        $typing=$conversation&&$rows->contains(fn($r)=>(int)$r->typing_conversation_id===(int)$conversation->id
            &&$r->typing_until&&Carbon::parse($r->typing_until)->gt($now)
            &&Carbon::parse($r->last_seen_at)->gte($now->copy()->subSeconds(18)));
        return ['online'=>$online,'lastSeen'=>$last?Carbon::parse($last)->toIso8601String():null,'typing'=>(bool)$typing];
    }

    public function forCustomer(?object $conversation): array
    {
        if(!Schema::hasTable('chat_presence'))return ['online'=>false,'lastSeen'=>null,'typing'=>false,'available'=>false];
        $rows=DB::table('chat_presence as p')->join('users as u','u.id','=','p.user_id')
            ->whereIn('u.account_type',['admin','employee'])->orderByDesc('p.last_seen_at')->get(['p.*']);
        $users=User::query()->whereIn('id',$rows->pluck('user_id'))->get()->keyBy('id');
        $access=app(AdminAccess::class);
        return $this->summarize($rows->filter(function($row)use($users,$access){
            $user=$users->get($row->user_id);
            if(!$user)return false;
            $permissions=$access->permissions($user);
            return in_array('chat.view',$permissions,true)&&in_array('chat.reply',$permissions,true);
        }),$conversation);
    }

    public function forStaff(?object $conversation): array
    {
        if(!Schema::hasTable('chat_presence'))return ['online'=>false,'lastSeen'=>null,'typing'=>false,'available'=>false];
        if(!$conversation)return $this->summarize(collect(),null);
        $customer=User::query()->find($conversation->customer_id);
        if(!$customer||!app(CustomerAccess::class)->allowed($customer))return $this->summarize(collect(),null);
        return $this->summarize(DB::table('chat_presence')->where('user_id',$customer->id)->get(),$conversation);
    }
}

