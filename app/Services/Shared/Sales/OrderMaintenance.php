<?php
namespace App\Services\Shared\Sales;

use Illuminate\Support\Facades\DB;

/** Atomically cancel only new, unconfirmed and unpaid cash orders after the configured deadline. */
final class OrderMaintenance
{
    public function __construct(private SalesPolicy $policy,private SalesRules $rules,private OrderWorkflow $orders) {}

    public function expire(int $limit=100): int
    {
        $p=$this->policy->data();
        if(!$p['reviewHours']||!$p['reviewFrom'])return 0;
        $review=$this->rules->id('orders','review');
        $unpaid=$this->rules->id('order_payment','unpaid');
        $ids=DB::table('orders')->where('status_id',$review)
            ->where('payment_method','cash')->where('payment_status_id',$unpaid)->whereNull('confirmed_at')
            ->where('created_at','>=',$p['reviewFrom'])
            ->where('created_at','<=',now()->subHours($p['reviewHours']))
            ->orderBy('id')->limit(max(1,min(500,$limit)))->pluck('id');
        $count=0;
        foreach($ids as $id){
            // A concurrent staff confirmation/payment wins if it acquires the order first.
            if(DB::transaction(function()use($id,$review,$unpaid){
                $o=DB::table('orders')->where('id',$id)->lockForUpdate()->first();
                if(!$o||(int)$o->status_id!==$review||(int)$o->payment_status_id!==$unpaid||
                    $o->payment_method!=='cash'||!empty($o->confirmed_at)||!$this->policy->reviewExpired($o,$this->policy->data()))return false;
                // Fail safe if historical payment data and order state differ.
                if(DB::table('payments')->where('order_id',$id)->whereIn('status_id',[
                    $this->rules->id('payments','paid'),$this->rules->id('payments','pending_review')
                ])->exists())return false;
                $this->orders->cancel($o,null,'انتهت مهلة الطلب غير المؤكد ولم يُسجّل دفع.',true);
                return true;
            },3))$count++;
        }
        return $count;
    }
}
