<?php
namespace App\Services\Shared\Marketing;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
final class MarketingPublic {
    public function __construct(private SalesRules $rules,private OfferEngine $engine){}
    public function offers(?array $storeProducts=null,?array $storeCategories=null):array{
        $products=collect($storeProducts??$this->rules->catalog->products(true))->keyBy('id');$categories=collect($storeCategories??$this->rules->catalog->categories(true))->keyBy('id');$out=[];
        foreach($this->engine->active()->where('is_visible',true)->orderByDesc('priority')->orderByDesc('id')->lazy(100) as $o){
            if($o->usage_limit&&$this->engine->used($o->id)->count()>=$o->usage_limit)continue;
            $p=DB::table('offer_products')->where('offer_id',$o->id)->where('target_role','buy')->pluck('product_id');$c=DB::table('offer_categories')->where('offer_id',$o->id)->pluck('category_id');
            if(($p->isNotEmpty()&&!$p->contains(fn($id)=>$products->has($id)))||($c->isNotEmpty()&&!$c->contains(fn($id)=>$categories->has($id))))continue;
            $product=$products->get($p->first());$category=$categories->get($c->first());
            $label=match($o->offer_type){'shipping'=>'مجاني','bundle'=>number_format($o->bundle_price,0).' ر.ي','bogo'=>$o->reward_method==='free'?'هدية':number_format($o->reward_value,0).'% ',default=>number_format($o->discount_value,0).($o->discount_type==='percent'?'%':' ر.ي')};
            $title=match($o->offer_type){'shipping'=>'التوصيل','bundle'=>'سعر الطقم','bogo'=>'القطعة الإضافية',default=>'خصم'};
            $details=[];if($o->minimum_order)$details[]='الحد الأدنى '.number_format($o->minimum_order).' ر.ي';if($o->maximum_discount)$details[]='حتى '.number_format($o->maximum_discount).' ر.ي';if($o->offer_type==='quantity')$details[]='عند شراء '.(int)$o->buy_quantity.' قطع مشمولة';if($o->offer_type==='bogo')$details[]='اشتري '.(int)$o->buy_quantity.' وأضيفي '.(int)$o->reward_quantity.' من قطعة الهدية إلى الحقيبة';if($o->once_per_customer)$details[]='مرة لكل حساب';
            $out[]=['id'=>$o->id,'name'=>$o->name,'description'=>$o->description,'label'=>$label,'kind'=>$title,'details'=>implode(' • ',$details),'code'=>$o->coupon_code,'image'=>$product['main']??$category['cover']??\App\Services\Shared\System\StoreIdentity::current()['mark'],'url'=>$product&&$p->count()===1?route('front.product.details',['id'=>$product['id']]):route('front.products',$category&&$c->count()===1?['category'=>$category['id']]:[])];
            if(count($out)>=30)break;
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
    public static function destinations():array {
        $catalog=app(SalesRules::class)->catalog;
        $options=['home'=>'الرئيسية','all'=>'كل المنتجات','categories'=>'الأقسام','new'=>'المضاف حديثًا','best'=>'الأكثر مبيعًا','offers'=>'العروض والخصومات','contact'=>'تواصل معنا','about'=>'من نحن','faq'=>'الأسئلة الشائعة','privacy'=>'الخصوصية','terms'=>'الشروط والأحكام','shipping'=>'معلومات التوصيل','returns'=>'الاستبدال والاسترجاع'];
        foreach($catalog->categories(true) as $c)$options['category:'.$c['id']]='قسم: '.$c['name'];
        foreach($catalog->publicSummaries() as $p)$options['product:'.$p['id']]='منتج: '.$p['name'];
        return $options;
    }
    private static function legacyCategoryId(string $destination,array $categories):?int
    {
        $names=['silver'=>'الفضيات','plated'=>'المطليات','watches'=>'الساعات','rings'=>'الخواتم','zircon'=>'الزركونات'];
        $name=$names[$destination]??null;
        if(!$name)return null;
        // Existing merchants may create "فضيات" instead of "الفضيات".
        $rows=collect($categories);
        $match=$rows->firstWhere('name',$name)??$rows->firstWhere('name',mb_substr($name,2));
        return $match?(int)$match['id']:null;
    }

    public static function link(string $destination):string {
        if($destination==='home')return url('/');
        if($destination==='contact')return url('/').'#darContact';
        if($destination==='categories')return route('front.products');
        if($destination==='new')return route('front.products',['fresh'=>1]);
        if($destination==='best')return route('front.products',['popular'=>1]);
        if($destination==='offers')return url('/').'#akOffers';
        if(in_array($destination,['about','faq','privacy','terms','shipping','returns'],true))return route('front.info',['section'=>$destination]);
        $catalog=app(SalesRules::class)->catalog;
        if(preg_match('/^(category|product):([1-9][0-9]*)$/D',$destination,$m)){
            $id=(int)$m[2];
            if($m[1]==='category'&&collect($catalog->categories(true))->contains('id',$id))return route('front.products',['category'=>$id]);
            if($m[1]==='product'&&count($catalog->products(true,$id)))return route('front.product.details',['id'=>$id]);
        }
        // Compatibility with already saved destination codes.
        $categoryId=self::legacyCategoryId($destination,$catalog->categories(true));
        return route('front.products',$categoryId?['category'=>$categoryId]:[]);
    }
    /**
     * The same published data drives all public links and homepage sections.
     * Keep this snapshot only for the current HTTP request, not across visits.
     */
    public static function rememberAvailability(array $categories,array $products,array $offers):array
    {
        $contact=app(SalesRules::class)->setting('marketing.contact',['visible'=>true]);
        $availability=[
            'home'=>true,
            'categories'=>count($categories)>0,
            'all'=>count($products)>0,
            'new'=>collect($products)->contains(fn($p)=>!empty($p['fresh'])),
            'best'=>collect($products)->contains(fn($p)=>($p['sold']??0)>0),
            'offers'=>count($offers)>0,
            'contact'=>(bool)($contact['visible']??true),
            'category_ids'=>array_map('intval',array_column($categories,'id')),
            'category_rows'=>$categories,
            'product_ids'=>array_map('intval',array_column($products,'id')),
        ];
        request()->attributes->set('_dar_public_section_availability',$availability);
        return $availability;
    }

    public static function availability():array
    {
        $saved=request()->attributes->get('_dar_public_section_availability');
        if(is_array($saved))return $saved;
        $catalog=app(SalesRules::class)->catalog;
        $categories=$catalog->categories(true);
        $products=$catalog->publicSummaries();
        $offers=app(self::class)->offers($products,$categories);
        return self::rememberAvailability($categories,$products,$offers);
    }

    public static function destinationAvailable(string $destination):bool
    {
        if(in_array($destination,['about','faq','privacy','terms','shipping','returns'],true))return true;
        $available=self::availability();
        if(in_array($destination,['home','categories','all','new','best','offers','contact'],true))return $available[$destination];
        if(preg_match('/^(category|product):([1-9][0-9]*)$/D',$destination,$m)){
            return in_array((int)$m[2],$available[$m[1].'_ids'],true);
        }
        // Saved legacy destinations are valid only while their real public category exists.
        return self::legacyCategoryId($destination,$available['category_rows'])!==null;
    }

    public static function navigation():array {
        $default=['home','categories','new','best','offers','contact'];
        $saved=app(SalesRules::class)->setting('marketing.navigation',['items'=>$default]);
        $items=array_values(array_unique(array_intersect($saved['items']??$default,$default)));
        if(!in_array('home',$items,true))array_unshift($items,'home');
        return array_values(array_filter($items,fn($key)=>self::destinationAvailable($key)));
    }
}

