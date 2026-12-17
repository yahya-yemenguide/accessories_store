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
    private function notice(User $u,string $kind,string $source,string $title,string $body,$date):void
    {
        $hash=hash('sha256','dar-admin|'.$u->id.'|'.$kind.'|'.$source);
        $id=substr($hash,0,8).'-'.substr($hash,8,4).'-4'.substr($hash,13,3).'-a'.substr($hash,17,3).'-'.substr($hash,20,12);
        DB::table('notifications')->insertOrIgnore(['id'=>$id,'type'=>'dar-admin','notifiable_type'=>User::class,'notifiable_id'=>$u->id,'data'=>json_encode(['category'=>$kind,'title'=>$title,'body'=>$body,'source'=>$source],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>$date??now(),'updated_at'=>now()]);
    }
    public function notifications(Request $r)
    {
        $u=$r->user();$this->accounts->require($u,'notifications.view');$prefs=$this->rules->setting('notifications.admin',[]);
        $spec=[
            'orders'=>['orders','طلب جديد','order_number','created_at'],
            'payments'=>['payments','تحويل مالي جديد','transfer_reference','created_at'],
            'returns'=>['return_requests','طلب استبدال أو استرجاع','id','created_at'],
            'reviews'=>['reviews','تقييم جديد','id','created_at'],
        ];
        foreach($spec as $kind=>[$table,$title,$field,$time]){
            if(!$this->permitted($r,$kind)||($prefs['admin.'.$kind]??true)===false)continue;
            $q=DB::table($table)->orderByDesc('id')->limit(50);
            if($kind==='payments')$q->where('method','transfer');
            if($kind==='reviews')$q->whereNull('parent_id')->whereIn('review_type',['store','product']);
            foreach($q->get(['id',$field,$time]) as $row)$this->notice($u,$kind,(string)$row->id,$title,$kind==='orders'?'الطلب '.$row->$field:($kind==='payments'?'رقم الحوالة '.$row->$field:'رقم '.$row->id),$row->$time);
        }
        if($this->permitted($r,'stock')&&($prefs['admin.stock']??true)){
            foreach(DB::table('product_variants as v')->join('products as p','p.id','=','v.product_id')->whereNull('v.deleted_at')->where('v.is_active',true)->whereRaw('v.stock_quantity <= COALESCE(v.low_stock_threshold,0)')->limit(100)->get(['v.id','v.updated_at','v.stock_quantity','p.name']) as $x)$this->notice($u,'stock',$x->id.'-'.$x->stock_quantity,'انخفاض المخزون',$x->name.' — المتبقي '.$x->stock_quantity,$x->updated_at);
        }
        $p=$this->accounts->access->permissions($u);
        if(($prefs['admin.messages']??true)&&in_array('chat.view',$p,true))foreach(DB::table('messages')->where('sender_type','customer')->whereNull('deleted_for_everyone_at')->orderByDesc('id')->limit(50)->get(['id','sent_at']) as $x)$this->notice($u,'messages','chat-'.$x->id,'رسالة جديدة','رسالة من عميلة',$x->sent_at);
        if(($prefs['admin.messages']??true)&&in_array('support.view',$p,true))foreach(DB::table('support_tickets')->orderByDesc('id')->limit(50)->get(['id','created_at']) as $x)$this->notice($u,'messages','support-'.$x->id,'رسالة تواصل','رسالة جديدة من المتجر الإلكتروني',$x->created_at);
        $rows=DB::table('notifications')->where('type','dar-admin')->where('notifiable_id',$u->id)->where('notifiable_type',User::class)->orderByDesc('created_at')->limit(300)->get();
        $map=['orders'=>['bag-check','sales',0],'payments'=>['wallet2','sales',1],'returns'=>['arrow-left-right','sales',2],'stock'=>['boxes','store',2],'messages'=>['chat-dots','engagement',2],'reviews'=>['star','engagement',1]];
        $out=[];$read=[];
        foreach($rows as $row){$d=json_decode($row->data,true);$kind=$d['category']??'';if(!isset($map[$kind])||!$this->permitted($r,$kind)||($prefs['admin.'.$kind]??true)===false)continue;
            if($kind==='messages'&&str_starts_with($d['source']??'','chat-')&&!in_array('chat.view',$p,true))continue;if($kind==='messages'&&str_starts_with($d['source']??'','support-')&&!in_array('support.view',$p,true))continue;[$icon,$section,$tab]=$map[$kind];$out[]=[$row->id,$kind,$d['title'],$d['body'],$icon,$section,$tab,Carbon::parse($row->created_at)->getTimestamp()*1000];if($row->read_at)$read[]=$row->id;
        }return ['items'=>$out,'read'=>$read];
    }
    public function read(Request $r)
    {
        $this->accounts->require($r->user(),'notifications.view');$d=$r->validate(['ids'=>'required|array|max:300','ids.*'=>'uuid']);
        DB::table('notifications')->where('type','dar-admin')->where('notifiable_id',$r->user()->id)->where('notifiable_type',User::class)->whereIn('id',$d['ids'])->update(['read_at'=>now(),'updated_at'=>now()]);
        return ['ok'=>true];
    }
}
