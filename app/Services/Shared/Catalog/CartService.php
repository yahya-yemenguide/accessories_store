<?php
namespace App\Services\Shared\Catalog;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CartService
{
    public function __construct(private CatalogData $catalog){}
    private function cart(Request $r,bool $create=false): ?object
    {
        // Guest carts belong to a random session token; authenticated carts belong to the current account.
        $status=$this->catalog->status('carts','active');
        $u=$r->user();
        if($u){
            if($create)DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
            $q=DB::table('carts')->where('user_id',$u->id)->where('status_id',$status)->orderByDesc('id');
            $match=$create?$q->lockForUpdate()->first():$q->first();
            if($match||!$create)return $match;
            $id=DB::table('carts')->insertGetId(['user_id'=>$u->id,'status_id'=>$status,'last_activity_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        }else{
            $token=$r->session()->get('dar_catalog_cart_token');
            if(!$token&&!$create)return null;
            if(!$token){$token=Str::random(64);$r->session()->put('dar_catalog_cart_token',$token);}
            $hash=hash('sha256',$token);
            $q=DB::table('carts')->where('guest_token_hash',$hash)->whereNull('user_id')->where('status_id',$status);
            $match=$create?$q->lockForUpdate()->first():$q->first();
            if($match||!$create)return $match;
            $id=DB::table('carts')->insertGetId(['guest_token_hash'=>$hash,'status_id'=>$status,'last_activity_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        }
        return DB::table('carts')->where('id',$id)->first();
    }
    public function mergeGuest(Request $r): void
    {
        $u=$r->user();$token=$r->session()->get('dar_catalog_cart_token');
        if(!$u||$u->account_type!=='customer'||!$token)return;
        DB::transaction(function()use($r,$u,$token){
            DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
            $guest=DB::table('carts')->whereNull('user_id')->where('guest_token_hash',hash('sha256',$token))->where('status_id',$this->catalog->status('carts','active'))->lockForUpdate()->first();
            if(!$guest)return;
            $target=$this->cart($r,true);
            foreach(DB::table('cart_items')->where('cart_id',$guest->id)->lockForUpdate()->get() as $line){
                $existing=DB::table('cart_items')->where('cart_id',$target->id)->where('variant_id',$line->variant_id)->lockForUpdate()->first();
                if($existing)DB::table('cart_items')->where('id',$existing->id)->update(['quantity'=>min(100000000,(int)$existing->quantity+(int)$line->quantity),'is_selected'=>$existing->is_selected||$line->is_selected,'updated_at'=>now()]);
                else DB::table('cart_items')->where('id',$line->id)->update(['cart_id'=>$target->id,'updated_at'=>now()]);
            }
            DB::table('cart_items')->where('cart_id',$guest->id)->delete();
            DB::table('carts')->where('id',$guest->id)->update(['status_id'=>$this->catalog->status('carts','abandoned'),'updated_at'=>now()]);
        },3);
        $r->session()->forget('dar_catalog_cart_token');
    }
    public function state(Request $r): array
    {
        $this->mergeGuest($r);$cart=$this->cart($r);
        if(!$cart)return ['items'=>[],'count'=>0];
        $lines=DB::table('cart_items')->where('cart_id',$cart->id)->orderByDesc('id')->get();
        if($lines->isEmpty())return ['items'=>[],'count'=>0];
        $ids=DB::table('product_variants')->whereIn('id',$lines->pluck('variant_id'))->distinct()->pluck('product_id')->all();
        $products=$this->catalog->products(true,null,$ids);$variants=[];
        foreach($products as $p)foreach($p['variants'] as $v)$variants[$v['id']]=[$p,$v];
        $items=[];$quoteRows=[];$subtotal=0;$valid=true;
        $withSummary=$r->routeIs('front.cart.change')||$r->boolean('summary');
        $rules=app(\App\Services\Shared\Sales\SalesRules::class);
        foreach($lines as $line){
            [$p,$v]=$variants[$line->variant_id]??[null,null];
            $items[]=['id'=>(int)$line->variant_id,'product_id'=>$p['id']??null,'name'=>$p['name']??'قطعة غير متاحة',
                'image'=>$v['image']??$p['main']??null,'option'=>$v?trim($v['color'].' '.$v['size']):'',
                'price'=>$v['price']??0,'available'=>$v['available']??0,'qty'=>(int)$line->quantity,'selected'=>(bool)$line->is_selected];
            if($withSummary&&$line->is_selected){
                if(!$p||!$v||(int)$line->quantity<1||(int)$line->quantity>$v['available']){$valid=false;continue;}
                $unit=$rules->minor($v['price']);$qty=(int)$line->quantity;
                if($unit>intdiv(99999999999999,$qty)||$subtotal+$unit*$qty>99999999999999){$valid=false;continue;}
                $subtotal+=$unit*$qty;
                $quoteRows[]=['product'=>$p['id'],'category'=>$p['cat'],'qty'=>$qty,'unit'=>$unit];
            }
        }
        $summary=null;
        if($valid&&$quoteRows){
            $q=app(\App\Services\Shared\Marketing\OfferEngine::class)->quote((int)($r->user()?->id??0),$quoteRows,0);
            $summary=['subtotal'=>$rules->amount($subtotal),'discount'=>$rules->amount($q['discount']),'total'=>$rules->amount($q['total'])];
        }
        return ['items'=>$items,'count'=>array_sum(array_column($items,'qty')),'summary'=>$summary];
    }
    public function change(Request $r,array $d): array
    {
        $this->mergeGuest($r);DB::transaction(function()use($r,$d){
            $cart=$this->cart($r,true);
            $id=(int)$d['variant_id'];
            $q=DB::table('cart_items')->where('cart_id',$cart->id)->where('variant_id',$id);
            $line=$q->lockForUpdate()->first();
            if($d['op']==='remove'){$q->delete();return;}
            if($d['op']==='select'){if($line)$q->update(['is_selected'=>(bool)$d['selected'],'updated_at'=>now()]);return;}
            $variant=DB::table('product_variants')->where('id',$id)->whereNull('deleted_at')->where('is_active',true)->first();
            $p=$variant?($this->catalog->products(true,(int)$variant->product_id)[0]??null):null;
            $v=$p?collect($p['variants'])->firstWhere('id',$id):null;
            $qty=$d['op']==='add'?(int)($line->quantity??0)+(int)$d['qty']:(int)$d['qty'];
            if(!$v||$qty<1||$qty>$v['available']||$qty>100000000)throw ValidationException::withMessages(['qty'=>'الكمية المطلوبة غير متوفرة.']);
            if($line)$q->update(['quantity'=>$qty,'updated_at'=>now()]+($d['op']==='add'?['is_selected'=>true]:[]));
            else DB::table('cart_items')->insert(['cart_id'=>$cart->id,'variant_id'=>$id,'quantity'=>$qty,'is_selected'=>true,'added_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('carts')->where('id',$cart->id)->update(['last_activity_at'=>now(),'updated_at'=>now()]);
        },3);
        return $this->state($r);
    }
}
