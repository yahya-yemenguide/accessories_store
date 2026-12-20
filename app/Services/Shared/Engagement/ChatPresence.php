<?php
namespace App\Services\Shared\Engagement;

use App\Models\User;
use App\Services\Admin\Auth\AdminAccess;
use App\Services\Front\Auth\CustomerAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB,Schema};

/** Authenticated browser activity, independent of whether the chat tab is open. */
final class ChatPresence
{
    private const ONLINE_SECONDS = 25;

    public function activity(User $actor): void
    {
        if(!Schema::hasTable('chat_presence'))return;
        // Global activity must never erase the typing indicator from another tab.
        DB::table('chat_presence')->upsert([[
            'user_id'=>$actor->id,'last_seen_at'=>now(),
        ]],['user_id'],['last_seen_at']);
    }

    public function touch(User $actor, ?object $conversation, bool $typing, bool $stop=false): void
    {
        if(!Schema::hasTable('chat_presence'))return;
        $this->activity($actor);
        if(!$conversation)return;
        $query=DB::table('chat_presence')->where('user_id',$actor->id);
        if($typing)$query->update(['typing_conversation_id'=>$conversation->id,'typing_until'=>now()->addSeconds(6)]);
        elseif($stop)$query->where('typing_conversation_id',$conversation->id)->update(['typing_conversation_id'=>null,'typing_until'=>null]);
    }

    private function summarize($rows, ?object $conversation, array $historical=[]): array
    {
        $now=now();$last=$rows->max('last_seen_at');
        $online=$last!==null&&Carbon::parse($last)->gte($now->copy()->subSeconds(self::ONLINE_SECONDS));
        $typing=$conversation&&$rows->contains(fn($r)=>(int)$r->typing_conversation_id===(int)$conversation->id
            &&$r->typing_until&&Carbon::parse($r->typing_until)->gt($now)
            &&Carbon::parse($r->last_seen_at)->gte($now->copy()->subSeconds(self::ONLINE_SECONDS)));
        // Existing login/message timestamps are evidence of past activity, not a live connection.
        foreach($historical as $date)if($date&&(!$last||Carbon::parse($date)->gt(Carbon::parse($last))))$last=$date;
        return ['online'=>$online,'lastSeen'=>$last?Carbon::parse($last)->toIso8601String():null,'typing'=>(bool)$typing,'available'=>true];
    }

    public function forCustomer(?object $conversation): array
    {
        if(!Schema::hasTable('chat_presence'))return ['online'=>false,'lastSeen'=>null,'typing'=>false,'available'=>false];
        $access=app(AdminAccess::class);
        $users=User::query()->whereIn('account_type',['admin','employee'])->get()->filter(function($user)use($access){
            $permissions=$access->permissions($user);
            return in_array('chat.view',$permissions,true)&&in_array('chat.reply',$permissions,true);
        });
        $ids=$users->pluck('id');
        $rows=DB::table('chat_presence')->whereIn('user_id',$ids)->get();
        $latestMessage=$conversation?DB::table('messages')->where('conversation_id',$conversation->id)
            ->whereIn('sender_id',$ids)->whereIn('sender_type',['admin','employee'])->max('sent_at'):null;
        return $this->summarize($rows,$conversation,[$users->max('last_login_at'),$latestMessage]);
    }

    public function forStaff(?object $conversation): array
    {
        if(!Schema::hasTable('chat_presence'))return ['online'=>false,'lastSeen'=>null,'typing'=>false,'available'=>false];
        if(!$conversation)return $this->summarize(collect(),null);
        $customer=User::query()->find($conversation->customer_id);
        if(!$customer||!app(CustomerAccess::class)->allowed($customer))return $this->summarize(collect(),null);
        $latestMessage=DB::table('messages')->where('conversation_id',$conversation->id)
            ->where('sender_id',$customer->id)->where('sender_type','customer')->max('sent_at');
        return $this->summarize(DB::table('chat_presence')->where('user_id',$customer->id)->get(),$conversation,[$customer->last_login_at,$latestMessage]);
    }
}
