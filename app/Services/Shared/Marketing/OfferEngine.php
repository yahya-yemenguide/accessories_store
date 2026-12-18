<?php
namespace App\Services\Shared\Marketing;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;

final class OfferEngine {
    public function __construct(private SalesRules $rules){}
    public function used(int $id,bool $lock=false){$q=DB::table('offer_redemptions')->where('offer_id',$id)->whereIn('status_id',[$this->rules->id('offer_redemptions','reserved'),$this->rules->id('offer_redemptions','redeemed')]);return ($lock?$q->lockForUpdate():$q)->get();}
    public function active(){return DB::table('offers')->where('status_id',$this->rules->id('offers','active'))->where('starts_at','<=',now())->where('ends_at','>',now());}
    // Read-only request snapshot. Checkout still reloads and locks the authoritative offers.
    public function previewSnapshot():array {
        $offers=$this->active()->whereNull('coupon_code')->orderBy('id')->get();
        $ids=$offers->pluck('id');
        return ['offers'=>$offers,
            'used'=>DB::table('offer_redemptions')->whereIn('offer_id',$ids)->whereIn('status_id',[$this->rules->id('offer_redemptions','reserved'),$this->rules->id('offer_redemptions','redeemed')])->get()->groupBy('offer_id'),
            'products'=>DB::table('offer_products')->whereIn('offer_id',$ids)->get()->groupBy('offer_id'),
            'categories'=>DB::table('offer_categories')->whereIn('offer_id',$ids)->get()->groupBy('offer_id')];
    }
    public function quote(int $uid,array $rows,int $fee,string $coupon='',bool $lock=false,?array $snapshot=null):array {
        $coupon=strtoupper(trim($coupon));$subtotal=array_sum(array_map(fn($r)=>$r['unit']*$r['qty'],$rows));$best=['offer'=>null,'lines'=>[],'discount'=>0,'shipping'=>0,'total'=>$subtotal+$fee];
        $q=$this->active()->orderBy('id');
        $q->where(fn($q)=>$coupon!==''?$q->where('coupon_code',$coupon):$q->whereNull('coupon_code'));
        $offers=$snapshot!==null&&!$lock&&$coupon===''?$snapshot['offers']:($lock?$q->lockForUpdate():$q)->get();
        foreach($offers as $o){
            if($subtotal<$this->rules->minor($o->minimum_order))continue;
            $used=$snapshot!==null&&!$lock&&$coupon===''?$snapshot['used']->get($o->id,collect()):$this->used($o->id,$lock);if(($o->usage_limit&&$used->count()>=$o->usage_limit)||($o->once_per_customer&&$used->contains('user_id',$uid)))continue;
            $pq=DB::table('offer_products')->where('offer_id',$o->id);$cq=DB::table('offer_categories')->where('offer_id',$o->id);
            $p=$snapshot!==null&&!$lock&&$coupon===''?$snapshot['products']->get($o->id,collect()):($lock?$pq->lockForUpdate():$pq)->get();
            $c=$snapshot!==null&&!$lock&&$coupon===''?$snapshot['categories']->get($o->id,collect())->pluck('category_id')->all():($lock?$cq->lockForUpdate():$cq)->pluck('category_id')->all();
            $ids=$p->where('target_role','buy')->pluck('product_id')->all();$reward=$p->firstWhere('target_role','reward')->product_id??null;
            if((in_array($o->offer_type,['product','bogo','bundle','quantity'],true)&&!$ids)||($o->offer_type==='category'&&!$c))continue;
            $eligible=[];$qty=0;foreach($rows as $i=>$r)if((!$ids||in_array($r['product'],$ids))&&(!$c||in_array($r['category'],$c))){$eligible[$i]=$r['unit']*$r['qty'];$qty+=$r['qty'];}
            $base=array_sum($eligible);$type=$o->offer_type;$shipping=0;$cut=0;
            if($type==='shipping'){$shipping=$fee;}
            elseif($type==='bundle'){
                $eligible=[];if(count($ids)<2)continue;
                foreach($ids as $id){$found=null;foreach($rows as $i=>$r)if($r['product']==$id&&$r['qty']>0&&($found===null||$r['unit']<$rows[$found]['unit']))$found=$i;if($found===null)continue 2;$eligible[$found]=$rows[$found]['unit'];}
                $base=array_sum($eligible);$cut=max(0,$base-$this->rules->minor($o->bundle_price));
            }elseif($type==='bogo'){
                if(!$reward||!$o->buy_quantity||!$o->reward_quantity)continue;
                $rewardRows=[];$rewardQty=0;$separate=0;foreach($rows as $i=>$r){if($r['product']==$reward){$rewardRows[$i]=$r;$rewardQty+=$r['qty'];}elseif(isset($eligible[$i]))$separate+=$r['qty'];}
                $buy=(int)$o->buy_quantity;$gift=(int)$o->reward_quantity;$groups=in_array($reward,$ids)?min(intdiv($qty,$buy+$gift),intdiv($rewardQty,$gift)):min(intdiv($separate,$buy),intdiv($rewardQty,$gift));
                if(!$groups)continue;$left=$groups*$gift;$eligible=[];uasort($rewardRows,fn($a,$b)=>$a['unit']<=>$b['unit']);
                foreach($rewardRows as $i=>$r){$n=min($left,$r['qty']);if($n)$eligible[$i]=$n*$r['unit'];$left-=$n;if(!$left)break;}
                $base=array_sum($eligible);$cut=$o->reward_method==='free'?$base:intdiv($base*min(10000,$this->rules->minor($o->reward_value)),10000);
            }else{
                if($type==='quantity'&&$qty<(int)$o->buy_quantity)continue;
                if(!$base)continue;
                $cut=$o->discount_type==='percent'?intdiv($base*min(10000,$this->rules->minor($o->discount_value)),10000):$this->rules->minor($o->discount_value);
            }
            if($o->maximum_discount)$cut=min($cut,$this->rules->minor($o->maximum_discount));
            $cut=min($base,$cut);if($cut+$shipping<=$best['discount']+$best['shipping'])continue;
            $alloc=[];$left=$cut;$remain=$base;
            foreach($eligible as $i=>$v){$n=$remain?min($v,$left,(int)floor($left*($v/$remain))):0;$alloc[$i]=$n;$left-=$n;$remain-=$v;}
            if($left)foreach($eligible as $i=>$v){$n=min($left,$v-$alloc[$i]);$alloc[$i]+=$n;$left-=$n;if(!$left)break;}
            $best=['offer'=>$o,'lines'=>$alloc,'discount'=>$cut,'shipping'=>$shipping,'total'=>$subtotal+$fee-$cut-$shipping];
        }
        if($coupon!==''&&!$best['offer'])$this->rules->fail('الكوبون غير صالح لهذا الطلب أو انتهى استخدامه.','coupon');
        return $best;
    }
    public function reserve(array $quote,int $uid,int $oid):?int {
        $o=$quote['offer'];if(!$o)return null;
        return DB::table('offer_redemptions')->insertGetId(['offer_id'=>$o->id,'user_id'=>$uid,'order_id'=>$oid,'coupon_code_snapshot'=>$o->coupon_code,'status_id'=>$this->rules->id('offer_redemptions','reserved'),'redeemed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
    }
    public function record(array $quote,int $oid,?int $rid,?int $item,int $amount):void {
        if(!$rid||!$amount)return;$o=$quote['offer'];
        DB::table('order_discounts')->insert(['order_id'=>$oid,'order_item_id'=>$item,'offer_id'=>$o->id,'redemption_id'=>$rid,'offer_name_snapshot'=>$o->name,'discount_scope'=>$item?'item':'shipping','discount_type'=>$o->discount_type,'discount_value'=>$o->discount_value,'discount_amount'=>$this->rules->amount($amount),'rule_snapshot'=>json_encode($o,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
    }
}
