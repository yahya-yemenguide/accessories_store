<?php
namespace App\Services\Shared\Sales;

use Illuminate\Support\Carbon;
use App\Services\Shared\System\PrivateSettings;

/** Server-side rules with a prospective effective date to protect existing orders. */
final class SalesPolicy
{
    public function __construct(private PrivateSettings $settings) {}

    public function data(): array
    {
        $raw=$this->settings->get('sales.lifecycle',[]);
        return [
            'reviewHours'=>max(0,min(720,(int)($raw['reviewHours']??0))),
            'returnDays'=>max(0,min(365,(int)($raw['returnDays']??0))),
            'reviewFrom'=>$raw['reviewFrom']??null,
            'returnFrom'=>$raw['returnFrom']??null,
            'returnHistory'=>is_array($raw['returnHistory']??null)?$raw['returnHistory']:[],
        ];
    }

    public function save(int $reviewHours,int $returnDays): void
    {
        $old=$this->data();
        $now=now()->toDateTimeString();
        $history=$old['returnHistory'];
        if(!$history&&$old['returnFrom'])$history[]=['from'=>$old['returnFrom'],'days'=>$old['returnDays']];
        if($returnDays!==$old['returnDays'])$history[]=['from'=>$now,'days'=>$returnDays];
        $this->settings->put('sales.lifecycle',[
            'reviewHours'=>$reviewHours,
            'returnDays'=>$returnDays,
            'reviewFrom'=>$reviewHours===0?null:($reviewHours===$old['reviewHours']&&$old['reviewFrom']?$old['reviewFrom']:$now),
            'returnFrom'=>$returnDays===0?null:($returnDays===$old['returnDays']&&$old['returnFrom']?$old['returnFrom']:$now),
            'returnHistory'=>$history,
        ]);
    }

    /** No retroactive restriction for deliveries that preceded the configured policy. */
    public function returnDeadline(object $order): ?Carbon
    {
        $p=$this->data();
        if(empty($order->delivered_at))return null;
        $delivered=Carbon::parse($order->delivered_at);$days=0;
        $snapshot=!empty($order->payment_plan)?json_decode($order->payment_plan,true):null;
        if(isset($snapshot['terms']['returnDays'])){
            $days=(int)$snapshot['terms']['returnDays'];
            return $days>0?$delivered->copy()->addDays($days):null;
        }
        $history=$p['returnHistory'];
        if(!$history&&$p['returnFrom'])$history[]=['from'=>$p['returnFrom'],'days'=>$p['returnDays']];
        foreach($history as $rule)if($delivered->gte(Carbon::parse($rule['from'])))$days=(int)$rule['days'];
        return $days>0?$delivered->copy()->addDays($days):null;
    }

    public function returnAllowed(object $order): bool
    {
        $deadline=$this->returnDeadline($order);
        return !$deadline||now()->lte($deadline);
    }

    public function reviewExpired(object $order,array $p): bool
    {
        if(!$p['reviewHours']||!$p['reviewFrom']||empty($order->created_at))return false;
        $created=Carbon::parse($order->created_at);
        return $created->gte(Carbon::parse($p['reviewFrom'])) &&
            $created->copy()->addHours($p['reviewHours'])->lte(now());
    }
}
