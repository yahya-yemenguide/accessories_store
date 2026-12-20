<?php
namespace App\Services\Admin\Sales;

use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Services\Shared\Catalog\CatalogData;

/** Orders are counted by creation; financial movements are recognized on their actual event dates. */
final class SalesReports
{
    public function __construct(private SalesRules $rules){}
    public function data(string $from,string $to):array
    {
        $start=Carbon::parse($from,'Asia/Aden')->startOfDay()->setTimezone(config('app.timezone'));
        $end=Carbon::parse($to,'Asia/Aden')->endOfDay()->setTimezone(config('app.timezone'));
        $range=[$start,$end];
        $orders=DB::table('orders as o')->whereBetween('o.created_at',$range);
        $delivered=$this->rules->id('orders','delivered');$cancelled=$this->rules->id('orders','cancelled');
        $done=$this->rules->id('returns','completed');$rejected=$this->rules->id('returns','rejected');
        $paidId=$this->rules->id('payments','paid');$pendingId=$this->rules->id('payments','pending_review');
        $refundDone=$this->rules->id('refunds','completed');$refundPending=$this->rules->id('refunds','pending');
        $list=(clone $orders)->selectRaw('COUNT(*) AS total, COALESCE(SUM(CASE WHEN o.status_id=? THEN 1 ELSE 0 END),0) AS delivered, COALESCE(SUM(CASE WHEN o.status_id=? THEN 1 ELSE 0 END),0) AS cancelled',[$delivered,$cancelled])->first();
        $del=DB::table('orders as o')->where('o.status_id',$delivered)->whereBetween('o.delivered_at',$range);
        $financial=(clone $del)->selectRaw('COALESCE(SUM(o.subtotal),0) AS gross, COALESCE(SUM(o.discount_total),0) AS discount, COALESCE(SUM(o.delivery_fee),0) AS fees')->first();
        $retained=(float)DB::table('orders')->where('status_id',$cancelled)->whereBetween('cancelled_at',$range)->sum('delivery_cost_retained');
        $cost=(float)(clone $del)->join('order_items as i','i.order_id','=','o.id')->selectRaw('COALESCE(SUM(i.quantity * i.unit_cost),0) AS amount')->value('amount');
        $returns=DB::table('orders as o')->join('order_items as i','i.order_id','=','o.id')->join('return_requests as r','r.order_item_id','=','i.id');
        $ret=(clone $returns)->whereBetween('r.created_at',$range);
        $completed=(clone $returns)->where('o.status_id',$delivered)->where('r.status_id',$done)->whereBetween('r.completed_at',$range);
        $stats=(clone $ret)->selectRaw("COUNT(*) AS total, COALESCE(SUM(CASE WHEN r.type='return' THEN 1 ELSE 0 END),0) AS return_count, COALESCE(SUM(CASE WHEN r.type='exchange' THEN 1 ELSE 0 END),0) AS exchange_count, COALESCE(SUM(CASE WHEN r.status_id=? THEN 1 ELSE 0 END),0) AS completed, COALESCE(SUM(CASE WHEN r.status_id=? THEN 1 ELSE 0 END),0) AS rejected",[$done,$rejected])->first();
        $adj=(clone $completed)->selectRaw("COALESCE(SUM(CASE WHEN r.type='return' THEN r.original_value ELSE 0 END),0) AS returned_value, COALESCE(SUM(CASE WHEN r.type='exchange' THEN r.price_difference ELSE 0 END),0) AS exchange_difference, COALESCE(SUM(r.restocked_quantity*i.unit_cost),0) AS restocked_cost, COALESCE(SUM(CASE WHEN r.type='exchange' THEN r.replacement_quantity*r.replacement_unit_cost ELSE 0 END),0) AS replacement_cost")->first();
        $sales=(float)$financial->gross-(float)$financial->discount-(float)$adj->returned_value+(float)$adj->exchange_difference;
        $cost=$cost-(float)$adj->restocked_cost+(float)$adj->replacement_cost;
        $paymentRows=DB::table('payments as p')->where(function($q)use($paidId,$pendingId,$range){
            $q->where(fn($q)=>$q->where('p.status_id',$paidId)->whereBetween('p.paid_at',$range))
              ->orWhere(fn($q)=>$q->where('p.status_id',$pendingId)->whereBetween('p.submitted_at',$range));
        });
        $refundRows=DB::table('refunds as r')->where(function($q)use($refundDone,$refundPending,$range){
            $q->where(fn($q)=>$q->where('r.status_id',$refundDone)->whereBetween('r.processed_at',$range))
              ->orWhere(fn($q)=>$q->where('r.status_id',$refundPending)->whereBetween('r.created_at',$range));
        });
        $paid=(float)(clone $paymentRows)->where('p.status_id',$paidId)->sum('p.amount');
        $refunded=(float)(clone $refundRows)->where('r.status_id',$refundDone)->sum('r.amount');
        $due=(float)(clone $refundRows)->where('r.status_id',$refundPending)->sum('r.amount');
        $pending=(float)(clone $paymentRows)->where('p.status_id',$pendingId)->sum('p.amount');
        $byMethod=[];
        foreach((clone $paymentRows)->selectRaw("p.method, p.wallet_name_snapshot, COUNT(DISTINCT p.order_id) AS count, COALESCE(SUM(CASE WHEN p.status_id=? THEN p.amount ELSE 0 END),0) AS paid, COALESCE(SUM(CASE WHEN p.status_id=? THEN p.amount ELSE 0 END),0) AS pending",[$paidId,$pendingId])->groupBy('p.method','p.wallet_name_snapshot')->get() as $p){
            $key=$p->method==='cash'?'cash':('wallet:'.($p->wallet_name_snapshot??''));
            $byMethod[$key]=['name'=>$p->method==='cash'?'الدفع عند الاستلام':($p->wallet_name_snapshot?:'تحويل إلكتروني'),'count'=>(int)$p->count,'paid'=>(float)$p->paid,'pending'=>(float)$p->pending,'refund'=>0,'due'=>0];
        }
        foreach((clone $refundRows)->join('payments as p','p.id','=','r.payment_id')->selectRaw("p.method,p.wallet_name_snapshot,COALESCE(SUM(CASE WHEN r.status_id=? THEN r.amount ELSE 0 END),0) AS refund,COALESCE(SUM(CASE WHEN r.status_id=? THEN r.amount ELSE 0 END),0) AS due",[$refundDone,$refundPending])->groupBy('p.method','p.wallet_name_snapshot')->get() as $p){
            $key=$p->method==='cash'?'cash':('wallet:'.($p->wallet_name_snapshot??''));
            if(!isset($byMethod[$key]))$byMethod[$key]=['name'=>$p->method==='cash'?'الدفع عند الاستلام':($p->wallet_name_snapshot?:'تحويل إلكتروني'),'count'=>0,'paid'=>0,'pending'=>0,'refund'=>0,'due'=>0];
            $byMethod[$key]['refund']+=(float)$p->refund;$byMethod[$key]['due']+=(float)$p->due;
        }
        // Product ranks use actual item snapshots, less completed returns/exchanges,
        // plus the actual replacement units. No generated prices, names or images.
        $products=[];
        foreach((clone $del)->join('order_items as i','i.order_id','=','o.id')->where('i.is_gift',false)->join('product_variants as v','v.id','=','i.variant_id')->selectRaw('v.product_id,i.product_name,SUM(i.quantity) AS qty,SUM(i.line_total) AS value,MAX(i.image_path_snapshot) AS image')->groupBy('v.product_id','i.product_name')->get() as $p){
            $k=(string)$p->product_id;if(!isset($products[$k]))$products[$k]=['id'=>(int)$p->product_id,'name'=>$p->product_name,'qty'=>0,'value'=>0,'image'=>CatalogData::image($p->image)];
            $products[$k]['qty']+=(int)$p->qty;$products[$k]['value']+=(float)$p->value;
        }
        foreach((clone $completed)->where('i.is_gift',false)->join('product_variants as v','v.id','=','i.variant_id')->selectRaw('v.product_id,MAX(i.product_name) AS name,SUM(r.quantity) AS qty,SUM(r.original_value) AS value')->groupBy('v.product_id')->get() as $p){
            $k=(string)$p->product_id;if(!isset($products[$k]))$products[$k]=['id'=>(int)$p->product_id,'name'=>$p->name,'qty'=>0,'value'=>0,'image'=>null];
            $products[$k]['qty']-=(int)$p->qty;$products[$k]['value']-=(float)$p->value;
        }
        foreach((clone $completed)->where('i.is_gift',false)->where('r.type','exchange')->join('product_variants as v','v.id','=','r.replacement_variant_id')->join('products as p','p.id','=','v.product_id')->selectRaw('v.product_id,p.name,SUM(r.replacement_quantity) AS qty,SUM(r.original_value+r.price_difference) AS value')->groupBy('v.product_id','p.name')->get() as $p){
            $k=(string)$p->product_id;if(!isset($products[$k]))$products[$k]=['id'=>(int)$p->product_id,'name'=>$p->name,'qty'=>0,'value'=>0,'image'=>null];
            $products[$k]['qty']+=(int)$p->qty;$products[$k]['value']+=(float)$p->value;
        }
        $ranked=array_values(array_filter($products,fn($p)=>$p['qty']>0));usort($ranked,fn($a,$b)=>($b['qty']<=>$a['qty'])?:($b['value']<=>$a['value']));
        $reason=(clone $ret)->whereNotNull('r.reason')->where('r.reason','!=','')->selectRaw('r.reason,COUNT(*) AS n')->groupBy('r.reason')->orderByDesc('n')->first();
        return ['orders'=>['total'=>(int)$list->total,'delivered'=>(int)$list->delivered,'cancelled'=>(int)$list->cancelled,'open'=>(int)$list->total-(int)$list->delivered-(int)$list->cancelled],
            'delivered_in_period'=>(clone $del)->count(),
            'finance'=>['retained_delivery'=>$retained,'gross'=>(float)$financial->gross,'discount'=>(float)$financial->discount,'fees'=>(float)$financial->fees,'returned'=>(float)$adj->returned_value,'exchange'=>(float)$adj->exchange_difference,'sales'=>$sales,'cost'=>$cost,'profit'=>$sales-$cost,'paid'=>$paid,'refund'=>$refunded,'due'=>$due,'pending'=>$pending],
            'products'=>$ranked,'payments'=>array_values($byMethod),'returns'=>['total'=>(int)$stats->total,'returns'=>(int)$stats->return_count,'exchanges'=>(int)$stats->exchange_count,'completed'=>(int)$stats->completed,'rejected'=>(int)$stats->rejected,'reason'=>$reason?['text'=>$reason->reason,'count'=>(int)$reason->n]:null,'refund'=>(float)(clone $refundRows)->whereNotNull('r.return_request_id')->where('r.status_id',$refundDone)->sum('r.amount')]];
    }
}
