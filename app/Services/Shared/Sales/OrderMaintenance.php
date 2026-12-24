<?php
namespace App\Services\Shared\Sales;

use Illuminate\Support\Facades\DB;

/** Never release a reservation while any claimed or received funds require reconciliation. */
final class OrderMaintenance
{
    public function __construct(private SalesPolicy $policy,private SalesRules $rules,private OrderWorkflow $orders,private PaymentPlan $plans) {}
    public function expire(int $limit=100): int
    {
        $p=$this->policy->data();$review=$this->rules->id('orders','review');
        $unpaid=$this->rules->id('order_payment','unpaid');$rejected=$this->rules->id('order_payment','rejected');
        $ids=DB::table('orders')->where('status_id',$review)->whereIn('payment_status_id',[$unpaid,$rejected])->whereNull('confirmed_at')
            ->where(function($q)use($p){
                $q->where(fn($x)=>$x->whereNotNull('payment_plan')->whereNotNull('payment_due_at')->where('payment_due_at','<=',now()));
                if($p['reviewHours']&&$p['reviewFrom'])$q->orWhere(fn($x)=>$x->whereNull('payment_plan')->where('payment_method','cash')->where('created_at','>=',$p['reviewFrom'])->where('created_at','<=',now()->subHours($p['reviewHours'])));
            })->orderBy('id')->limit(max(1,min(500,$limit)))->pluck('id');
        $count=0;
        foreach($ids as $id){
            if(DB::transaction(function()use($id,$review,$unpaid,$rejected){
                $o=DB::table('orders')->where('id',$id)->lockForUpdate()->first();
                if(!$o||(int)$o->status_id!==$review||!in_array((int)$o->payment_status_id,[$unpaid,$rejected],true)||$o->confirmed_at)return false;
                $due=$this->plans->snapshot($o)?($o->payment_due_at&&now()->gte(\Illuminate\Support\Carbon::parse($o->payment_due_at))):($o->payment_method==='cash'&&$this->policy->reviewExpired($o,$this->policy->data()));
                if(!$due||$this->plans->pending($o)||$this->plans->paid($o)>0)return false;
                $this->orders->cancel($o,null,'انتهت مهلة الطلب ولم تسجل دفعة مؤكدة.',true);
                return true;
            },3))$count++;
        }
        return $count;
    }
}
