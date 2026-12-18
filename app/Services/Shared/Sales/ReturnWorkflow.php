<?php
namespace App\Services\Shared\Sales;

use Illuminate\Support\Facades\DB;

final class ReturnWorkflow
{
    public function __construct(private SalesRules $rules,private OrderWorkflow $orders){}
    public function create(object $o,int $itemId,int $user,array $d):int {
        if($this->rules->code($o->status_id)!=='delivered')$this->rules->fail('المرتجع متاح بعد التسليم فقط.');
        if(!app(SalesPolicy::class)->returnAllowed($o))$this->rules->fail('انتهت مدة الاسترجاع أو الاستبدال المحددة في سياسة المتجر.');
        $item=DB::table('order_items')->where('id',$itemId)->where('order_id',$o->id)->lockForUpdate()->first();abort_unless($item,404);
        $used=DB::table('return_requests')->where('order_item_id',$item->id)->where('status_id','!=',$this->rules->id('returns','rejected'))->sum('quantity');
        $qty=(int)$d['quantity'];if($qty<1||$qty>(int)$item->quantity-(int)$used)$this->rules->fail('كمية المرتجع تتجاوز الكمية القابلة للإرجاع.');
        $type=$d['type'];$lineValue=$this->rules->minor($item->line_total);$old=intdiv($lineValue,(int)$item->quantity)*$qty+intdiv(($lineValue%(int)$item->quantity)*$qty,(int)$item->quantity);$difference=0;$replacement=[];
        if($type==='exchange'){
            $v=DB::table('product_variants')->where('id',$d['replacement']??0)->lockForUpdate()->first();
            $p=$v?DB::table('products')->where('id',$v->product_id)->whereNull('deleted_at')->where('is_visible',true)->where('status_id',$this->rules->id('products','active'))->first():null;
            if(!$p||!$v->is_active||$v->deleted_at||(int)$v->stock_quantity-$this->rules->catalog->reserved($v->id)<$qty)$this->rules->fail('البديل غير متاح بالكمية المطلوبة.');
            $price=$this->rules->minor($v->selling_price??$p->selling_price);
            if($price>intdiv(99999999999999,$qty))$this->rules->fail('سعر البديل يتجاوز الحد المسموح.');
            $difference=$price*$qty-$old;
            $replacement=['replacement_variant_id'=>$v->id,'replacement_quantity'=>$qty,'replacement_name_snapshot'=>$p->name,'replacement_unit_price'=>$this->rules->amount($price),'replacement_unit_cost'=>$v->cost_price??$p->cost_price];
        }
        $id=DB::table('return_requests')->insertGetId(['return_number'=>$this->rules->reference('RT'),'order_item_id'=>$item->id,'requested_by'=>$user,'type'=>$type,'status_id'=>$this->rules->id('returns','review'),'quantity'=>$qty,'reason'=>$d['reason'],'original_value'=>$this->rules->amount($old),'price_difference'=>$difference<0?'-'.$this->rules->amount(-$difference):$this->rules->amount($difference),'restocked_quantity'=>0,'created_at'=>now(),'updated_at'=>now()]+$replacement);
        $this->rules->history('return_status_history','return_request_id',$id,null,$this->rules->id('returns','review'),$user);
        $this->rules->notify($o,'تم تسجيل طلب الاسترجاع أو الاستبدال',$o->order_number);return $id;
    }
    public function orderFor(int $id):object {
        $oid=DB::table('return_requests as r')->join('order_items as i','i.id','=','r.order_item_id')->where('r.id',$id)->value('i.order_id');abort_unless($oid,404);return $this->orders->order((int)$oid);
    }
    public function step(object $o,int $id,int $actor,string $op,array $d):void {
        $r=DB::table('return_requests')->where('id',$id)->lockForUpdate()->first();abort_unless($r,404);
        $item=DB::table('order_items')->where('id',$r->order_item_id)->where('order_id',$o->id)->first();abort_unless($item,404);
        $from=$this->rules->code($r->status_id);
        $to=match($op){'accept'=>$from==='review'?'accepted':null,'reject'=>in_array($from,['review','accepted'],true)?'rejected':null,'receive'=>$from==='accepted'?'received':null,'complete'=>$from==='received'?'completed':null,default=>null};
        if(!$to)$this->rules->fail('هذه الحركة غير مسموحة في الحالة الحالية.');
        $changes=['processed_by'=>$actor,'admin_note'=>$d['note']??$r->admin_note];
        if($to==='accepted'&&$r->type==='exchange')$this->rules->reserve((int)$r->replacement_variant_id,(int)$r->replacement_quantity,null,$r->id);
        if($to==='rejected'){
            if(!trim($d['note']??''))$this->rules->fail('سبب الرفض مطلوب.');
            foreach(DB::table('inventory_reservations')->where('return_request_id',$r->id)->where('status_id',$this->rules->id('inventory_reservations','reserved'))->get() as $res)$this->rules->settleReservation($res,false,$actor,'رفض الاستبدال');
        }
        if($to==='received'){
            $changes['received_at']=now();$changes['condition']=$d['condition']??'unchecked';
        }
        if($to==='completed'){
            $restock=(int)($d['restock']??0);if($restock<0||$restock>(int)$r->quantity)$this->rules->fail('عدد القطع الصالحة للمخزون غير صحيح.');
            if($restock){
                $v=DB::table('product_variants')->where('id',$item->variant_id)->lockForUpdate()->first();
                if($v->deleted_at)$this->rules->fail('لا يمكن إرجاع قطع إلى خيار مؤرشف.');
                $this->rules->movement($v,$restock,$actor,'إرجاع قطعة صالحة للمخزون',$item->id,$r->id);
            }
            $value=$this->rules->minor($r->original_value);$refund=$r->type==='return'?$value:0;
            if($r->type==='exchange'){
                $diff=(string)$r->price_difference;
                $amount=$this->rules->minor(ltrim($diff,'-'));
                if(str_starts_with($diff,'-'))$refund=$amount;
                elseif($amount>0){
                    if(empty($d['cash_confirmed']))$this->rules->fail('سجّل التحصيل الفعلي لفرق سعر الاستبدال.');
                    $pid=DB::table('payments')->insertGetId(['order_id'=>$o->id,'return_request_id'=>$r->id,'attempt_number'=>(int)DB::table('payments')->where('order_id',$o->id)->max('attempt_number')+1,'method'=>'cash','status_id'=>$this->rules->id('payments','paid'),'amount'=>$this->rules->amount($amount),'currency_code'=>'YER','submitted_at'=>now(),'reviewed_by'=>$actor,'reviewed_at'=>now(),'paid_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
                    $this->rules->history('payment_status_history','payment_id',$pid,null,$this->rules->id('payments','paid'),$actor,'تحصيل فرق الاستبدال');
                }
                $res=DB::table('inventory_reservations')->where('return_request_id',$r->id)->where('status_id',$this->rules->id('inventory_reservations','reserved'))->first();
                if(!$res)$this->rules->fail('حجز البديل غير موجود.');
                $this->rules->settleReservation($res,true,$actor,'تسليم البديل');
                if(!str_starts_with($diff,'-')&&$amount>0)$this->orders->invoice($o,$actor,'exchange',$id,$this->rules->amount($amount));
            }
            if($refund>0){
                $paid=DB::table('payments')->where('order_id',$o->id)->whereNull('return_request_id')->where('status_id',$this->rules->id('payments','paid'))->orderBy('id')->get();
                $left=$refund;
                foreach($paid as $p){
                    $allocated=DB::table('refunds')->where('payment_id',$p->id)->whereIn('status_id',[$this->rules->id('refunds','pending'),$this->rules->id('refunds','completed')])->sum('amount');
                    $part=min($left,max(0,$this->rules->minor($p->amount)-$this->rules->minor($allocated)));
                    if($part){$this->orders->refund($o,$p,$part,$r->id,'استرجاع أو استبدال '.$r->return_number);$left-=$part;}
                }
                if($left)$this->rules->fail('المبلغ المحصل لا يغطي قيمة الاسترداد.');
                $this->orders->paymentStatus($o,'refund_pending');
            }
            $changes['completed_at']=now();$changes['restocked_quantity']=$restock;
        }
        $status=$this->rules->id('returns',$to);
        DB::table('return_requests')->where('id',$id)->update($changes+['status_id'=>$status,'updated_at'=>now()]);
        $this->rules->history('return_status_history','return_request_id',$id,$r->status_id,$status,$actor,$d['note']??null);
        $this->rules->notify($o,'تحديث الاسترجاع أو الاستبدال',$r->return_number.' — '.DB::table('statuses')->where('id',$status)->value('name'));
    }
}
