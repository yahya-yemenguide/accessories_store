<?php
namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Admin\Sales\SalesReports;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

final class LiveDashboardController extends Controller
{
    public function __construct(private AccountManager $accounts,private SalesRules $rules,private SalesReports $reports){}
    public function data(Request $r)
    {
        $this->accounts->require($r->user(),'dashboard.view');$period=$r->validate(['period'=>'required|in:day,week,month,year'])['period'];
        $now=now('Asia/Aden');$start=match($period){'day'=>$now->copy()->startOfDay(),'week'=>$now->copy()->startOfWeek(Carbon::SATURDAY),'month'=>$now->copy()->startOfMonth(),'year'=>$now->copy()->startOfYear()};
        $range=[$start->copy()->setTimezone(config('app.timezone')),$now->copy()->setTimezone(config('app.timezone'))];$orders=DB::table('orders as o')->whereBetween('o.created_at',$range);
        $summary=$this->reports->data($start->toDateString(),$now->toDateString());$finance=$summary['finance'];$all=$summary['orders'];
        $labels=[];$sales=[];$profits=[];$day=$start->copy();while($day->lte($now)){
            $end=match($period){'year'=>$day->copy()->endOfMonth(),'month'=>$day->copy()->addDays(4)->endOfDay(),default=>$day->copy()->endOfDay()};if($end->gt($now))$end=$now->copy();
            $labels[]=match($period){'year'=>$day->format('m/Y'),'month'=>$day->format('d').'–'.$end->format('d'),default=>$day->format('d/m')};
            $part=$period==='day'?$summary:$this->reports->data($day->toDateString(),$end->toDateString());$sales[]=$part['finance']['sales'];$profits[]=$part['finance']['profit'];$day=$end->copy()->addDay()->startOfDay();
        }
        $cats=[];$rank=array_slice($summary['products'],0,5);
        $lookup=DB::table('products as p')->join('categories as c','c.id','=','p.category_id')->whereIn('p.id',array_column($summary['products'],'id'))->pluck('c.name','p.id');
        foreach($summary['products'] as $p){$name=$lookup[$p['id']]??'غير مصنف';$cats[$name]=($cats[$name]??0)+$p['qty'];}
        $statuses=(clone $orders)->join('statuses as s','s.id','=','o.status_id')->selectRaw('s.code,COUNT(*) as n')->groupBy('s.code')->pluck('n','s.code');
        $low=DB::table('product_variants')->whereNull('deleted_at')->where('is_active',true)->whereRaw('stock_quantity <= COALESCE(low_stock_threshold,0)')->count();
        $heat=array_fill(0,7,array_fill(0,12,0));$dates=(clone $orders)->select('o.created_at')->cursor();foreach($dates as $row){$d=Carbon::parse($row->created_at)->timezone('Asia/Aden');$heat[($d->dayOfWeek+1)%7][intdiv($d->hour,2)]++;}
        $recent=in_array('orders.view',$this->accounts->access->permissions($r->user()),true)?(clone $orders)->join('users as u','u.id','=','o.user_id')->join('statuses as s','s.id','=','o.status_id')->orderByDesc('o.id')->limit(8)->get(['o.order_number','u.name','o.grand_total','s.name as status','s.code']):collect();
        return ['labels'=>$labels,'sales'=>$sales,'profits'=>$profits,'categories'=>array_map(fn($k,$v)=>['name'=>$k,'value'=>$v],array_keys($cats),array_values($cats)),'products'=>$rank,'orders'=>[(int)($statuses['review']??0),(int)($statuses['confirmed']??0)+(int)($statuses['preparing']??0)+(int)($statuses['ready']??0),(int)($statuses['shipping']??0),(int)($statuses['delivered']??0),(int)($statuses['cancelled']??0)],'target'=>(float)$this->rules->setting('dashboard.sales_goal.'.$period,0),'heat'=>$heat,'recent'=>$recent,'kpis'=>['orders'=>$all['total'],'sales'=>$finance['sales'],'profit'=>$finance['profit'],'customers'=>DB::table('users')->where('account_type','customer')->whereNull('deleted_at')->whereBetween('created_at',$range)->count(),'products'=>DB::table('products')->whereNull('deleted_at')->count(),'stock'=>$low]];
    }
    private function permitted(Request $r,string $kind):bool
    {
        $p=$this->accounts->access->permissions($r->user());return match($kind){'orders'=>in_array('orders.view',$p,true),'payments'=>in_array('payments.view',$p,true),'stock'=>in_array('inventory.view',$p,true),'returns'=>in_array('returns.view',$p,true),'messages'=>(bool)array_intersect(['chat.view','support.view'],$p),'reviews'=>in_array('reviews.view',$p,true),default=>false};
    }
    private array $templates=[];
    private function notice(User $u,string $kind,string $source,string $title,string $body,$date,array $variables=[]):void
    {
        $event=match($kind){'orders'=>'order.created','payments'=>'payment.submitted','stock'=>'inventory.low','reviews'=>'review.created','messages'=>str_starts_with($source,'chat-')?'message.received':'support.received','returns'=>'return.created',default=>''};
        $template=$this->templates[$event]??null;
        if($template){
            $tokens=[];foreach($variables as $key=>$value)$tokens['{'.$key.'}']=(string)$value;
            $t=strtr($template->title_template,$tokens);$b=strtr($template->body_template,$tokens);
            if(!preg_match('/\{[a-z_]+\}/i',$t.$b)){$title=$t;$body=$b;}
        }
        $hash=hash('sha256','dar-admin|'.$u->id.'|'.$kind.'|'.$source);
        $id=substr($hash,0,8).'-'.substr($hash,8,4).'-4'.substr($hash,13,3).'-a'.substr($hash,17,3).'-'.substr($hash,20,12);
        DB::table('notifications')->insertOrIgnore(['id'=>$id,'type'=>'dar-admin','notifiable_type'=>User::class,'notifiable_id'=>$u->id,'data'=>json_encode(['category'=>$kind,'title'=>$title,'body'=>$body,'source'=>$source],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>$date??now(),'updated_at'=>now()]);
    }

    private function visible(Request $r)
    {
        $u=$r->user();$prefs=$this->rules->setting('notifications.admin',[]);
        $kinds=array_values(array_filter(['orders','payments','returns','stock','messages','reviews'],fn($kind)=>$this->permitted($r,$kind)&&($prefs['admin.'.$kind]??true)!==false));
        $p=$this->accounts->access->permissions($u);
        return DB::table('notifications')->where('type','dar-admin')->where('notifiable_id',$u->id)->where('notifiable_type',User::class)
            ->whereIn('data->category',$kinds)
            ->where(function($q)use($p){
                $q->where('data->category','!=','messages')->orWhere(function($q)use($p){
                    $q->where('data->category','messages')->where(function($q)use($p){
                        $q->whereRaw('1=0');
                        if(in_array('chat.view',$p,true))$q->orWhere('data->source','like','chat-%');
                        if(in_array('support.view',$p,true))$q->orWhere('data->source','like','support-%');
                    });
                });
            });
    }

    // Iterate by primary key, with an expiring cursor for repeat polling.
    // Expiration allows historical backfill after restores / permission changes.
    private function syncRows(User $u,string $source,$query,callable $create):void
    {
        $key='dar-admin-notices-v2:'.$u->id.':'.$source;
        $cursor=(int)\Illuminate\Support\Facades\Cache::get($key,0);
        $last=$cursor;
        $query->where('id','>',$cursor)->chunkById(200,function($rows)use($create,&$last){
            foreach($rows as $row){$create($row);$last=max($last,(int)$row->id);}
        });
        // Do not extend indefinitely on a poll with no new rows.
        if($last!==$cursor)\Illuminate\Support\Facades\Cache::put($key,$last,now()->addMinutes(15));
    }

    private function sync(Request $r):void
    {
        $u=$r->user();$prefs=$this->rules->setting('notifications.admin',[]);
        $this->templates=DB::table('notification_templates')->where('channel','database')->where('recipient_type','admin')->where('is_active',true)->get()->keyBy('event_code')->all();
        foreach(['orders'=>'orders','payments'=>'payments','returns'=>'return_requests','reviews'=>'reviews'] as $kind=>$table){
            if(!$this->permitted($r,$kind)||($prefs['admin.'.$kind]??true)===false)continue;
            $q=DB::table($table);
            if($kind==='payments')$q->where('method','transfer');
            if($kind==='reviews')$q->whereNull('parent_id')->whereIn('review_type',['store','product']);
            $this->syncRows($u,$kind,$q,function($row)use($u,$kind){
                [$title,$body,$vars]=match($kind){
                    'orders'=>['طلب جديد','الطلب '.$row->order_number,['order_number'=>$row->order_number]],
                    'payments'=>['تحويل مالي جديد','رقم الحوالة '.($row->transfer_reference??$row->id),['order_number'=>DB::table('orders')->where('id',$row->order_id)->value('order_number')??$row->order_id,'transfer_reference'=>$row->transfer_reference??'']],
                    'returns'=>['طلب استبدال أو استرجاع','رقم '.($row->return_number??$row->id),['return_number'=>$row->return_number??$row->id]],
                    default=>['تقييم جديد','تقييم رقم '.$row->id,['review_id'=>$row->id]],
                };
                $this->notice($u,$kind,(string)$row->id,$title,$body,$row->created_at,$vars);
            });
        }
        if($this->permitted($r,'stock')&&($prefs['admin.stock']??true)){
            // Stock can change without a new variant ID, so evaluate current stock every poll.
            $reserved=$this->rules->catalog->reservedQuery()->selectRaw('variant_id, SUM(quantity) AS total')->groupBy('variant_id');
            DB::table('product_variants as v')->join('products as p','p.id','=','v.product_id')->leftJoinSub($reserved,'r','r.variant_id','=','v.id')
                ->whereNull('v.deleted_at')->whereNull('p.deleted_at')->where('v.is_active',true)
                ->where('p.status_id',$this->rules->id('products','active'))
                ->whereRaw('v.stock_quantity - COALESCE(r.total,0) <= COALESCE(v.low_stock_threshold,p.low_stock_threshold,0)')
                ->select('v.id','v.updated_at','v.stock_quantity','p.name','r.total as reserved')
                ->chunkById(200,function($rows)use($u){
                    foreach($rows as $x){$available=max(0,(int)$x->stock_quantity-(int)$x->reserved);$this->notice($u,'stock',$x->id.'-'.$available,'انخفاض المخزون',$x->name.' — المتبقي '.$available,$x->updated_at,['product_name'=>$x->name,'available_quantity'=>$available]);}
                },'v.id','id');
        }
        $p=$this->accounts->access->permissions($u);
        if(($prefs['admin.messages']??true)&&in_array('chat.view',$p,true))
            $this->syncRows($u,'chat',DB::table('messages')->where('sender_type','customer')->whereNull('deleted_for_everyone_at'),fn($x)=>$this->notice($u,'messages','chat-'.$x->id,'رسالة جديدة','رسالة من عميلة — رقم '.$x->id,$x->sent_at,['message_id'=>$x->id]));
        if(($prefs['admin.messages']??true)&&in_array('support.view',$p,true))
            $this->syncRows($u,'support',DB::table('support_tickets'),fn($x)=>$this->notice($u,'messages','support-'.$x->id,'رسالة تواصل',$x->subject.' — '.$x->ticket_number,$x->created_at,['ticket_number'=>$x->ticket_number,'subject'=>$x->subject]));
    }

    public function notifications(Request $r)
    {
        $this->accounts->require($r->user(),'notifications.view');
        $d=$r->validate(['page'=>'sometimes|integer|min:1','filter'=>'sometimes|in:all,unread,orders,payments,returns,stock,messages,reviews','preview'=>'sometimes|boolean']);
        $this->sync($r);
        $visible=$this->visible($r);
        $unread=(clone $visible)->whereNull('read_at')->count();
        $filter=$d['filter']??'all';$page=(int)($d['page']??1);$size=30;
        $q=clone $visible;
        if($filter==='unread')$q->whereNull('read_at');elseif($filter!=='all')$q->where('data->category',$filter);
        $total=$q->count();$pages=max(1,(int)ceil($total/$size));$page=min($page,$pages);
        $map=['orders'=>['bag-check','sales',0],'payments'=>['wallet2','sales',1],'returns'=>['arrow-left-right','sales',2],'stock'=>['boxes','store',2],'messages'=>['chat-dots','engagement',2],'reviews'=>['star','engagement',1]];
        $format=function($rows)use($map){
            $out=[];$read=[];
            foreach($rows as $row){$d=json_decode($row->data,true);$kind=$d['category']??'';if(!isset($map[$kind]))continue;[$icon,$section,$tab]=$map[$kind];$out[]=[$row->id,$kind,$d['title'],$d['body'],$icon,$section,$tab,Carbon::parse($row->created_at)->getTimestamp()*1000];if($row->read_at)$read[]=$row->id;}
            return ['items'=>$out,'read'=>$read];
        };
        $mini=$format((clone $visible)->orderByDesc('created_at')->orderByDesc('id')->limit(4)->get());
        $full=($d['preview']??false)?$mini:$format($q->orderByDesc('created_at')->orderByDesc('id')->forPage($page,$size)->get());
        return $full+['preview'=>$mini,'unread'=>$unread,'total'=>$total,'page'=>$page,'pages'=>$pages];
    }
    public function read(Request $r)
    {
        $this->accounts->require($r->user(),'notifications.view');
        $d=$r->validate(['all'=>'sometimes|boolean','ids'=>'required_without:all|array|max:300','ids.*'=>'uuid']);
        $q=$this->visible($r)->whereNull('read_at');
        if(!($d['all']??false))$q->whereIn('id',$d['ids']??[]);
        $q->update(['read_at'=>now(),'updated_at'=>now()]);
        return ['ok'=>true];
    }
}
