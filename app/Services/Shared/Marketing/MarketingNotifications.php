<?php

namespace App\Services\Shared\Marketing;

use App\Models\User;
use App\Services\Shared\Auth\AccountStatus;
use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\System\PrivateSettings;
use Illuminate\Support\Facades\{Cache,DB};

final class MarketingNotifications
{
    public function __construct(private SalesRules $rules, private PrivateSettings $settings, private AccountStatus $accounts) {}

    public function run(): int
    {
        $lock=Cache::lock('dar:marketing-notifications',600);
        if (!$lock->get()) return 0;
        try {
            // Start from installation, not from all historical products and offers.
            $since=$this->settings->get('marketing.notifications_started');
            if (!$since) {
                $this->settings->put('marketing.notifications_started',now()->format('Y-m-d H:i:s'));
                return 0;
            }
            $status=$this->accounts->statusId('accounts','active');
            if (!$status) return 0;
            $count=0;
            $products=DB::table('products as p')->whereIn('p.category_id',array_column($this->rules->catalog->categories(true),'id'))
                ->where('p.status_id',$this->rules->id('products','active'))->where('p.is_visible',true)->whereNull('p.deleted_at')
                ->where('p.published_at','>=',$since)->where('p.published_at','<=',now())
                ->select('p.id','p.name')->orderBy('p.id');
            $offers=DB::table('offers')->where('status_id',$this->rules->id('offers','active'))
                ->where('is_visible',true)->where('starts_at','<=',now())->where('ends_at','>',now())
                ->where(fn($q)=>$q->where('created_at','>=',$since)->orWhere('starts_at','>=',$since))
                ->select('id','name')->orderBy('id');
            foreach ([['newProducts',$products,'منتج جديد'],['offers',$offers,'عرض جديد']] as [$category,$query,$title]) {
                foreach ($query->lazyById(100,$category==='newProducts'?'p.id':'id','id') as $event) {
                    $key='marketing.notice.'.$category.'.'.$event->id;
                    if ($this->settings->get($key,false)) continue;
                    $count += DB::transaction(function () use ($key,$event,$category,$title,$status) {
                        $sent=0;
                        DB::table('users as u')->join('user_preferences as p','p.user_id','=','u.id')
                            ->where('u.account_type','customer')->where('u.status_id',$status)->whereNull('u.role_id')
                            ->whereNull('u.deleted_at')->whereNotNull('u.email_verified_at')->where('u.must_change_password',false)
                            ->select('u.id','p.notification_preferences')->chunkById(200,function($users)use($event,$category,$title,&$sent){
                                $rows=[];
                                foreach ($users as $user) {
                                    $prefs=json_decode($user->notification_preferences??'{}',true);
                                    if (($prefs[$category]??false)!==true) continue;
                                    $hex=hash('sha256','dar-marketing:'.$category.':'.$event->id.':'.$user->id);
                                    $uuid=substr($hex,0,8).'-'.substr($hex,8,4).'-5'.substr($hex,13,3).'-a'.substr($hex,17,3).'-'.substr($hex,20,12);
                                    $rows[]=['id'=>$uuid,'type'=>$category,'notifiable_type'=>User::class,'notifiable_id'=>$user->id,
                                        'data'=>json_encode(['category'=>$category,'title'=>$title,'body'=>$event->name],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                                        'created_at'=>now(),'updated_at'=>now()];
                                }
                                if ($rows) $sent+=DB::table('notifications')->insertOrIgnore($rows);
                            },'u.id','id');
                        $this->settings->put($key,true);
                        return $sent;
                    });
                }
            }
            return $count;
        } finally { $lock->release(); }
    }
}
