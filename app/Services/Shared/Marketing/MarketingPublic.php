<?php
namespace App\Services\Shared\Marketing;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
final class MarketingPublic {
    public function __construct(private SalesRules $rules,private OfferEngine $engine){}
    public function offers():array{
        $products=collect($this->rules->catalog->products(true))->keyBy('id');$categories=collect($this->rules->catalog->categories(true))->keyBy('id');$out=[];
        foreach($this->engine->active()->where('is_visible',true)->orderByDesc('priority')->orderByDesc('id')->limit(30)->get() as $o){
            if($o->usage_limit&&$this->engine->used($o->id)->count()>=$o->usage_limit)continue;
            $p=DB::table('offer_products')->where('offer_id',$o->id)->where('target_role','buy')->pluck('product_id');$c=DB::table('offer_categories')->where('offer_id',$o->id)->pluck('category_id');
            if(($p->isNotEmpty()&&!$p->contains(fn($id)=>$products->has($id)))||($c->isNotEmpty()&&!$c->contains(fn($id)=>$categories->has($id))))continue;
            $product=$products->get($p->first());$category=$categories->get($c->first());
            $label=match($o->offer_type){'shipping'=>'مجاني','bundle'=>number_format($o->bundle_price,0).' ر.ي','bogo'=>$o->reward_method==='free'?'هدية':number_format($o->reward_value,0).'% ',default=>number_format($o->discount_value,0).($o->discount_type==='percent'?'%':' ر.ي')};
            $title=match($o->offer_type){'shipping'=>'التوصيل','bundle'=>'سعر الطقم','bogo'=>'القطعة الإضافية',default=>'خصم'};
            $details=[];if($o->minimum_order)$details[]='الحد الأدنى '.number_format($o->minimum_order).' ر.ي';if($o->maximum_discount)$details[]='حتى '.number_format($o->maximum_discount).' ر.ي';if($o->offer_type==='quantity')$details[]='عند شراء '.(int)$o->buy_quantity.' قطع مشمولة';if($o->offer_type==='bogo')$details[]='اشتري '.(int)$o->buy_quantity.' وأضيفي '.(int)$o->reward_quantity.' من قطعة الهدية إلى الحقيبة';if($o->once_per_customer)$details[]='مرة لكل حساب';
            $out[]=['id'=>$o->id,'name'=>$o->name,'description'=>$o->description,'label'=>$label,'kind'=>$title,'details'=>implode(' • ',$details),'code'=>$o->coupon_code,'image'=>$product['main']??$category['cover']??asset('assets/images/front/dar-alkurdi-mark.png'),'url'=>$product&&$p->count()===1?route('front.product.details',['id'=>$product['id']]):route('front.products',$category&&$c->count()===1?['category'=>$category['id']]:[])];
        }return $out;
    }
    public function activeAds(){return DB::table('advertisements')->where('status_id',$this->rules->id('advertisements','active'))->where('starts_at','<=',now())->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>',now()));}
    public function ads(Request $r):array{
        $mobile=preg_match('/Mobile|Android|iPhone|iPad/i',(string)$r->userAgent())?'mobile':'desktop';
        $q=$this->activeAds()->whereIn('device_type',['all',$mobile])->orderBy('sort_order')->orderByDesc('id')->limit(12);
        $rows=$q->get()->filter(fn($a)=>$a->destination_type==='none'||$this->destination($a)!==null)->values();
        $ids=$rows->pluck('id');if($ids->isNotEmpty())DB::table('advertisements')->whereIn('id',$ids)->increment('impressions');
        return $rows->all();
    }
    public function destination(object $a):?string{
        return match($a->destination_type){
            'product'=>count($this->rules->catalog->products(true,(int)$a->target_product_id))?route('front.product.details',['id'=>$a->target_product_id]):null,
            'category'=>collect($this->rules->catalog->categories(true))->contains('id',$a->target_category_id)?route('front.products',['category'=>$a->target_category_id]):null,
            'offer'=>collect($this->offers())->contains('id',$a->target_offer_id)?url('/').'#akOffers':null,
            default=>null
        };
    }
    public function click(int $id){$a=$this->activeAds()->where('id',$id)->first();abort_unless($a&&($url=$this->destination($a)),404);DB::table('advertisements')->where('id',$id)->increment('clicks');return redirect()->to($url);}
    public static function link(string $destination):string {
        $sections=['home'=>'','categories'=>'#categories','new'=>'#featured-products','best'=>'#best-sellers','offers'=>'#akOffers','contact'=>'#darContact'];
        if(isset($sections[$destination]))return url('/').$sections[$destination];
        if(in_array($destination,['about','faq','privacy','terms','shipping','returns'],true))return route('front.info',['section'=>$destination]);
        $names=['silver'=>'الفضيات','plated'=>'المطليات','watches'=>'الساعات','rings'=>'الخواتم','zircon'=>'الزركونات'];
        $name=$names[$destination]??null;$cat=$name?collect(app(SalesRules::class)->catalog->categories(true))->firstWhere('name',$name):null;
        return route('front.products',$cat?['category'=>$cat['id']]:[]);
    }
}
