<?php
namespace App\Services\Shared\Sales;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OrderWorkflow
{
    public function __construct(public SalesRules $rules,private PaymentPlan $plans){}
    public function order(int $id):object {$o=DB::table('orders')->where('id',$id)->lockForUpdate()->first();abort_unless($o,404);return $o;}
    public function status(object $o,string $to,?int $actor,?string $note=null,array $extra=[]):void{
        $id=$this->rules->id('orders',$to);DB::table('orders')->where('id',$o->id)->update(['status_id'=>$id,'updated_at'=>now()]+$extra);
        $this->rules->history('order_status_history','order_id',$o->id,(int)$o->status_id,$id,$actor,$note);
        $label=DB::table('statuses')->where('id',$id)->value('name');
        $this->rules->notify($o,'تحديث حالة الطلب',$o->order_number.' — '.$label);
    }
    public function advance(object $o,int $actor):void {
        $state=$this->rules->code($o->status_id);$paid=$this->plans->remaining($o)===0;
        $to=match($state){'review'=>'confirmed','confirmed'=>'preparing','preparing'=>'ready','ready'=>$o->delivery_method==='pickup'?'delivered':'shipping','shipping'=>'delivered',default=>null};
        if(!$to)$this->rules->fail('لا يمكن تحديث هذا الطلب.');
        if($state==='review'&&!empty($o->payment_due_at)&&now()->gte(\Illuminate\Support\Carbon::parse($o->payment_due_at))&&!$this->plans->paid($o)&&!$this->plans->pending($o))$this->rules->fail('انتهت مهلة الطلب. مددي المهلة أو ألغيه قبل التأكيد.');
        if($this->plans->pending($o)||$this->plans->paid($o)<$this->plans->upfront($o))$this->rules->fail('يجب اعتماد الدفعة المطلوبة قبل متابعة الطلب.');
        if($to==='delivered'&&!$paid)$this->rules->fail('يجب تسجيل التحصيل النقدي قبل التسليم.');
        $extra=match($to){'confirmed'=>['confirmed_at'=>now()],'shipping'=>['dispatched_at'=>now()],'delivered'=>['delivered_at'=>now(),'received_at'=>now()],default=>[]};
        if($to==='delivered'){
            $items=DB::table('order_items')->where('order_id',$o->id)->orderBy('variant_id')->get();
            foreach($items as $item){
                $res=DB::table('inventory_reservations')->where('order_item_id',$item->id)->whereNull('return_request_id')->where('status_id',$this->rules->id('inventory_reservations','reserved'))->first();
                if(!$res||(int)$res->quantity!==(int)$item->quantity)$this->rules->fail('حجز إحدى القطع غير مكتمل.');
                $this->rules->settleReservation($res,true,$actor,'تسليم الطلب '.$o->order_number);
            }
        }
        $this->status($o,$to,$actor,null,$extra);
        if($to==='delivered'){DB::table('offer_redemptions')->where('order_id',$o->id)->where('status_id',$this->rules->id('offer_redemptions','reserved'))->update(['status_id'=>$this->rules->id('offer_redemptions','redeemed'),'updated_at'=>now()]);$this->invoice($o,$actor);}
    }
    public function paymentStatus(object $o,string $code):void {DB::table('orders')->where('id',$o->id)->update(['payment_status_id'=>$this->rules->id('order_payment',$code),'updated_at'=>now()]);}
    public function paymentReview(object $o,int $paymentId,int $actor,bool $approve,?string $reason,?string $verifiedReference=null,?string $actualAmount=null):void{
        $cancelled=$this->rules->code($o->status_id)==='cancelled';
        $remaining=$this->plans->remaining($o);
        $p=DB::table('payments')->where('id',$paymentId)->where('order_id',$o->id)->lockForUpdate()->first();
        if(!$p||$p->return_request_id||$this->rules->code($p->status_id)!=='pending_review'||$p->method!=='transfer')$this->rules->fail('لا توجد حوالة قابلة للمراجعة.');
        if($approve){
            if($this->rules->code($o->payment_status_id)!=='pending_review')$this->rules->fail('الحوالة لا تطابق الطلب.');
            if(($this->plans->snapshot($o)['explicit']??false)&&$actualAmount===null)$this->rules->fail('أدخل مبلغ التحويل المستلم فعليًا.','actual_amount');
            $actual=$this->rules->minor($actualAmount??$p->amount);
            if($actual<=0)$this->rules->fail('المبلغ المستلم يجب أن يكون أكبر من صفر.','actual_amount');
            DB::table('wallet_accounts')->where('id',$p->wallet_account_id)->lockForUpdate()->first();
            // A receipt is required from the customer; only the reviewer must establish
            // the real transaction reference before claiming the funds as paid.
            $transaction=trim((string)($verifiedReference??(($this->plans->snapshot($o)['explicit']??false)?'':$p->transfer_reference)));
            if($transaction===''||mb_strlen($transaction)>100)$this->rules->fail('أدخل مرجع الحوالة الفعلي من سجل المحفظة قبل الاعتماد.','reference');
            $ref=hash('sha256',$p->wallet_account_id.':'.mb_strtolower($transaction));
            if(DB::table('payments')->where('approved_reference_key',$ref)->where('id','!=',$p->id)->lockForUpdate()->first(['id']))$this->rules->fail('سبق اعتماد الرقم المرجعي.');
        }elseif(!trim((string)$reason))$this->rules->fail('أدخل سبب رفض الحوالة.');
        $status=$this->rules->id('payments',$approve?'paid':'rejected');
        DB::table('payments')->where('id',$p->id)->update(['status_id'=>$status,'amount'=>$approve?$this->rules->amount($actual):$p->amount,'claimed_amount'=>$p->claimed_amount??$p->amount,'approved_reference_key'=>$approve?$ref:null,'transfer_reference'=>$approve?$transaction:$p->transfer_reference,'reviewed_by'=>$actor,'reviewed_at'=>now(),'paid_at'=>$approve?now():null,'rejection_reason'=>$approve?null:$reason,'updated_at'=>now()]);
        $this->rules->history('payment_status_history','payment_id',$p->id,$p->status_id,$status,$actor,$reason);
        if($approve){
            $p->amount=$this->rules->amount($actual);
            if($cancelled)$this->refund($o,$p,$actual,null,'حوالة متأخرة لطلب ملغي');
            elseif($actual>$remaining)$this->refund($o,$p,$actual-$remaining,null,PaymentPlan::EXCESS);
        }
        if($cancelled){
            $pending=DB::table('refunds')->where('order_id',$o->id)->where('status_id',$this->rules->id('refunds','pending'))->exists();
            $this->paymentStatus($o,$pending?'refund_pending':($this->plans->paid($o)>0?((float)($o->delivery_cost_retained??0)>0?(DB::table('refunds')->where('order_id',$o->id)->where('status_id',$this->rules->id('refunds','completed'))->exists()?'partially_refunded':'retained'):'refunded'):'unpaid'));
        }else $this->paymentStatus($o,$this->plans->state($o,!$approve));
        $this->rules->notify($o,$approve?'تم اعتماد الحوالة':'تعذر اعتماد الحوالة',$o->order_number.($reason?' — '.$reason:''));
    }
    public function cash(object $o,int $actor):void {
        $state=$this->rules->code($o->status_id);
        if($o->payment_method!=='cash'||!in_array($state,['ready','shipping'],true)||$this->plans->pending($o)||$this->plans->paid($o)<$this->plans->upfront($o)||$this->plans->remaining($o)<=0)$this->rules->fail('التحصيل متاح عند الاستلام أو التسليم فقط.');
        $pid=DB::table('payments')->insertGetId(['order_id'=>$o->id,'attempt_number'=>(int)DB::table('payments')->where('order_id',$o->id)->max('attempt_number')+1,'method'=>'cash','status_id'=>$this->rules->id('payments','paid'),'amount'=>$this->rules->amount($this->plans->remaining($o)),'currency_code'=>'YER','submitted_at'=>now(),'reviewed_by'=>$actor,'reviewed_at'=>now(),'paid_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $this->rules->history('payment_status_history','payment_id',$pid,null,$this->rules->id('payments','paid'),$actor,'تم التحصيل النقدي');$this->paymentStatus($o,'paid');$this->rules->notify($o,'تم تسجيل التحصيل النقدي',$o->order_number);
    }
    public function cancel(object $o,?int $actor,string $reason,bool $customer=false,bool $physicalReturn=false,int $retained=0):void {
        $state=$this->rules->code($o->status_id);
        if(!in_array($state,$customer?['review']:($physicalReturn?['delivery_failed']:['review','confirmed','preparing','ready']),true)||!trim($reason))$this->rules->fail('لا يمكن إلغاء الطلب في هذه الحالة.');
        if($this->plans->pending($o)||$this->rules->code($o->payment_status_id)==='pending_review')$this->rules->fail('يجب مراجعة الحوالة أولًا قبل الإلغاء.');
        foreach(DB::table('inventory_reservations as r')->join('order_items as i','i.id','=','r.order_item_id')->where('i.order_id',$o->id)->whereNull('r.return_request_id')->where('r.status_id',$this->rules->id('inventory_reservations','reserved'))->orderBy('r.variant_id')->select('r.*')->get() as $r)$this->rules->settleReservation($r,false,$actor,'إلغاء الطلب');
        $paid=DB::table('payments')->where('order_id',$o->id)->where('status_id',$this->rules->id('payments','paid'))->whereNull('return_request_id')->get();
        if($paid->isNotEmpty()){
            $retainLeft=$retained;
            foreach($paid as $p){
                $allocated=DB::table('refunds')->where('payment_id',$p->id)->whereIn('status_id',[$this->rules->id('refunds','pending'),$this->rules->id('refunds','completed')])->sum('amount');
                $available=max(0,$this->rules->minor($p->amount)-$this->rules->minor($allocated));
                $keep=min($available,$retainLeft);$retainLeft-=$keep;
                $this->refund($o,$p,$available-$keep,null,'إلغاء الطلب: '.$reason);
            }
            $this->paymentStatus($o,DB::table('refunds')->where('order_id',$o->id)->where('status_id',$this->rules->id('refunds','pending'))->exists()?'refund_pending':($retained>0?($this->rules->minor(DB::table('refunds')->where('order_id',$o->id)->where('status_id',$this->rules->id('refunds','completed'))->sum('amount'))>0?'partially_refunded':'retained'):'refunded'));
        }
        else {
            foreach(DB::table('payments')->where('order_id',$o->id)->where('status_id',$this->rules->id('payments','pending_review'))->get() as $p){
                DB::table('payments')->where('id',$p->id)->update(['status_id'=>$this->rules->id('payments','cancelled'),'updated_at'=>now()]);
                $this->rules->history('payment_status_history','payment_id',$p->id,$p->status_id,$this->rules->id('payments','cancelled'),$actor,$reason);
            }
            $this->paymentStatus($o,'unpaid');
        }
        DB::table('offer_redemptions')->where('order_id',$o->id)->where('status_id',$this->rules->id('offer_redemptions','reserved'))->update(['status_id'=>$this->rules->id('offer_redemptions','released'),'released_at'=>now(),'updated_at'=>now()]);
        $this->status($o,'cancelled',$actor,$reason,['cancelled_at'=>now(),'cancellation_reason'=>$reason,'delivery_cost_retained'=>$this->rules->amount($retained)]);
    }
    public function extendPayment(object $o,int $actor,int $hours,string $reason):void {
        if($this->rules->code($o->status_id)!=='review'||empty($o->payment_due_at)||$hours<1||$hours>720||!trim($reason)||$this->plans->pending($o)||($this->plans->upfront($o)>0&&$this->plans->paid($o)>=$this->plans->upfront($o)))$this->rules->fail('لا توجد مهلة دفع قابلة للتمديد.');
        $deadline=now()->addHours($hours);
        DB::table('orders')->where('id',$o->id)->update(['payment_due_at'=>$deadline,'updated_at'=>now()]);
        DB::table('inventory_reservations')->whereIn('order_item_id',DB::table('order_items')->where('order_id',$o->id)->select('id'))->where('status_id',$this->rules->id('inventory_reservations','reserved'))->update(['expires_at'=>$deadline]);
        $this->rules->history('order_status_history','order_id',$o->id,$o->status_id,$o->status_id,$actor,'تم تمديد المهلة: '.$reason);
        $this->rules->notify($o,'تم تمديد مهلة الطلب',$o->order_number.' — '.$deadline->toDateTimeString());
    }
    public function deliveryFailed(object $o,int $actor,string $reason,bool $refused):void {
        if($this->rules->code($o->status_id)!=='shipping'||$o->delivery_method!=='delivery'||!trim($reason))$this->rules->fail('تسجيل التعذر متاح للطلبات قيد التوصيل فقط.');
        $this->status($o,'delivery_failed',$actor,$reason,['delivery_notes'=>($refused?'CUSTOMER_REFUSED:':'DELIVERY_FAILED:').$reason]);
    }
    public function retryDelivery(object $o,int $actor,string $reason):void {
        if($this->rules->code($o->status_id)!=='delivery_failed'||!trim($reason)||$this->plans->pending($o))$this->rules->fail('أدخل سبب إعادة المحاولة بعد مراجعة أي حوالة معلقة.');
        $this->status($o,'shipping',$actor,$reason,['delivery_notes'=>null,'dispatched_at'=>now()]);
    }
    public function returnedToStore(object $o,int $actor,string $reason,bool $confirmed,?string $deliveryCost=null):void {
        if(!$confirmed||$this->rules->code($o->status_id)!=='delivery_failed')$this->rules->fail('أكّد عودة وفحص جميع المنتجات في المتجر أولًا.');
        $retained=$this->rules->minor($deliveryCost??'0');
        if($retained>0){
            $plan=$this->plans->snapshot($o);
            if(empty($plan['retainDelivery'])||!str_starts_with((string)$o->delivery_notes,'CUSTOMER_REFUSED:')||$retained>min($this->rules->minor($o->delivery_fee),$this->plans->paid($o)))$this->rules->fail('لا يسمح بخصم هذه الرسوم وفق سياسة الطلب والمبالغ المحصلة.');
            $reason.=' — تكلفة توصيل فعلية محتجزة: '.$this->rules->amount($retained).' ر.ي';
        }
        $this->cancel($o,$actor,$reason,false,true,$retained);
    }
    public function refund(object $o,object $p,int $value,?int $return,string $reason):void{
        if($value<=0)return;
        $allocated=DB::table('refunds')->where('payment_id',$p->id)->whereIn('status_id',[$this->rules->id('refunds','pending'),$this->rules->id('refunds','completed')])->sum('amount');
        if($this->rules->minor($allocated)+$value>$this->rules->minor($p->amount))$this->rules->fail('قيمة الاسترداد تتجاوز المبلغ المحصل.');
        DB::table('refunds')->insert(['order_id'=>$o->id,'payment_id'=>$p->id,'return_request_id'=>$return,'refund_number'=>$this->rules->reference('RF'),'amount'=>$this->rules->amount($value),'currency_code'=>'YER','status_id'=>$this->rules->id('refunds','pending'),'refund_method'=>$p->method,'reason'=>$reason,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function completeRefund(object $o,int $id,int $actor,string $reference):void{
        $r=DB::table('refunds')->where('order_id',$o->id)->where('id',$id)->lockForUpdate()->first();
        if(!$r||$this->rules->code($r->status_id)!=='pending'||!trim($reference))$this->rules->fail('أدخل مرجع الاسترداد الفعلي.');
        if($r->refund_method==='transfer'){
            $wallet=DB::table('payments')->where('id',$r->payment_id)->value('wallet_account_id');
            if($wallet){
                DB::table('wallet_accounts')->where('id',$wallet)->lockForUpdate()->first();
                if(DB::table('refunds as r')->join('payments as p','p.id','=','r.payment_id')->where('p.wallet_account_id',$wallet)->where('r.id','!=',$id)->where('r.status_id',$this->rules->id('refunds','completed'))->whereRaw('LOWER(TRIM(r.transaction_reference)) = ?',[mb_strtolower(trim($reference))])->exists())$this->rules->fail('مرجع الاسترداد مستخدم مسبقًا.');
            }
        }
        DB::table('refunds')->where('id',$id)->update(['status_id'=>$this->rules->id('refunds','completed'),'transaction_reference'=>$reference,'processed_by'=>$actor,'processed_at'=>now(),'updated_at'=>now()]);
        $pending=DB::table('refunds')->where('order_id',$o->id)->where('status_id',$this->rules->id('refunds','pending'))->exists();
        $paid=DB::table('payments')->where('order_id',$o->id)->where('status_id',$this->rules->id('payments','paid'))->sum('amount');
        $refunded=DB::table('refunds')->where('order_id',$o->id)->where('status_id',$this->rules->id('refunds','completed'))->sum('amount');
        if($r->reason===PaymentPlan::EXCESS&&$this->rules->code($o->status_id)!=='cancelled'&&!DB::table('refunds')->where('order_id',$o->id)->where('reason','!=',PaymentPlan::EXCESS)->exists()){
            // Returning an excess transfer does not make an otherwise paid order unpaid.
            $this->paymentStatus($o,$this->plans->state($o));
        }else $this->paymentStatus($o,$pending?'refund_pending':($this->rules->minor($refunded)>=$this->rules->minor($paid)?'refunded':'partially_refunded'));
        $this->rules->notify($o,'تم تسجيل الاسترداد',$o->order_number.' — '.$r->amount.' ر.ي');
        $this->invoice($o,$actor,'credit',$r->return_request_id,$r->amount,$r->refund_number);
    }
    public function invoice(object $o,int $actor,string $type='sale',?int $return=null,mixed $credit=null,?string $ref=null):void {
        if($type==='sale'&&DB::table('invoices')->where('order_id',$o->id)->where('invoice_type','sale')->exists())return;
        $items=DB::table('order_items')->where('order_id',$o->id)->get(['product_name','color_name','size_name','quantity','unit_price','line_total']);
        $base=DB::table('invoices')->where('order_id',$o->id)->where('invoice_type','sale')->value('id');
        DB::table('invoices')->insert(['order_id'=>$o->id,'invoice_number'=>$this->rules->reference('INV'),'invoice_type'=>$type,'related_invoice_id'=>$type==='sale'?null:$base,'return_request_id'=>$return,'currency_code'=>'YER','subtotal'=>$credit??$o->subtotal,'discount_total'=>$credit!==null?0:$o->discount_total,'delivery_fee'=>$credit!==null?0:$o->delivery_fee,'grand_total'=>$credit??$o->grand_total,'snapshot_data'=>json_encode(['order'=>$o->order_number,'recipient'=>$o->recipient_name,'items'=>$type==='sale'?$items:[],'refund_reference'=>$ref],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'issued_by'=>$actor,'issued_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
    }
}
