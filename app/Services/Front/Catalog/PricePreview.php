<?php
namespace App\Services\Front\Catalog;

use App\Models\User;
use App\Services\Shared\Marketing\OfferEngine;
use App\Services\Shared\Sales\SalesRules;

final class PricePreview
{
    public function __construct(private OfferEngine $engine,private SalesRules $rules){}
    public function products(array $products,?User $user=null):array
    {
        if(!$products)return [];
        $snapshot=$this->engine->previewSnapshot();
        $uid=(int)($user?->id??0);
        foreach($products as &$p){
            $p['display_price']=$p['price'];$p['original_price']=0;$p['has_offer']=false;$p['display_variant']=null;
            foreach($p['variants'] as &$v){
                $v['display_price']=$v['price'];$v['original_price']=0;
                if($v['available']<=0)continue;
                $unit=$this->rules->minor($v['price']);
                if($unit>0){
                    $quote=$this->engine->quote($uid,[['unit'=>$unit,'qty'=>1,'product'=>$p['id'],'category'=>$p['cat']]],0,'',false,$snapshot);
                    $offer=$quote['offer'];
                    if($offer&&$offer->is_visible&&(!$offer->once_per_customer||$user?->account_type==='customer')&&$quote['discount']>0){
                        $v['display_price']=(float)$this->rules->amount($unit-(int)$quote['discount']);
                        $v['original_price']=$v['price'];$p['has_offer']=true;
                    }
                }
                if($p['display_variant']===null||$v['display_price']<$p['display_price']){
                    $p['display_variant']=$v['id'];$p['display_price']=$v['display_price'];$p['original_price']=$v['original_price'];
                }
            }
            unset($v);
        }
        unset($p);
        return $products;
    }
}
