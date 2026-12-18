<?php
namespace App\Http\Controllers\Admin\Marketing;
use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\Marketing\OfferEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class MarketingController extends Controller
{
    public function __construct(private AccountManager $accounts,private SalesRules $rules,private OfferEngine $engine){}
    private function date($v):string { return Carbon::parse($v,'Asia/Aden')->setTimezone(config('app.timezone'))->toDateTimeString(); }
    private function local($v):string { return $v?Carbon::parse($v,config('app.timezone'))->setTimezone('Asia/Aden')->format('Y-m-d\TH:i'):''; }
    private function need($ok,$key,$msg):void {if(!$ok)$this->accounts->field($key,$msg);}
    private function catalog():array {
        $products=$this->rules->catalog->products(true);$categories=$this->rules->catalog->categories(true);
        return ['products'=>array_map(fn($p)=>['id'=>$p['id'],'name'=>$p['name'],'cat'=>$p['cat'],'price'=>$p['price']??0,'image'=>$p['main']],$products),'categories'=>array_map(fn($c)=>['id'=>$c['id'],'name'=>$c['name'],'image'=>$c['cover']],$categories)];
    }
    private function can(Request $r,string $type):bool {return in_array($type.'.manage',$this->accounts->access->permissions($r->user()),true);}
    private function offerData($o):array {
        $p=DB::table('offer_products')->where('offer_id',$o->id)->get();$c=DB::table('offer_categories')->where('offer_id',$o->id)->pluck('category_id');
        $targets=$c->isNotEmpty()?$c:$p->where('target_role','buy')->pluck('product_id');
        $s=$this->rules->code($o->status_id);
        return ['id'=>(int)$o->id,'name'=>$o->name,'description'=>$o->description??'','type'=>$o->offer_type,'code'=>$o->coupon_code??'','method'=>$o->discount_type,'value'=>(float)($o->offer_type==='bundle'?$o->bundle_price:($o->offer_type==='bogo'?$o->reward_value:$o->discount_value)),'targets'=>$targets->map(fn($id)=>(string)$id)->values()->all(),'scope'=>$c->isNotEmpty()?'category':($targets->isNotEmpty()?'product':'store'),'buyQty'=>(int)($o->buy_quantity??2),'rewardQty'=>(int)($o->reward_quantity??1),'rewardProduct'=>(string)($p->firstWhere('target_role','reward')->product_id??''),'rewardMethod'=>$o->reward_method??'free','min'=>(float)$o->minimum_order,'max'=>(float)$o->maximum_discount,'limit'=>(int)$o->usage_limit,'once'=>(bool)$o->once_per_customer,'start'=>$this->local($o->starts_at),'end'=>$this->local($o->ends_at),'enabled'=>$s==='active','archived'=>$s==='archived','ended'=>$s==='ended','visible'=>(bool)$o->is_visible,'used'=>$this->engine->used($o->id)->count(),'art'=>$o->artwork_path??'auto'];
    }
    public function offers(Request $r){$this->accounts->require($r->user(),'offers.view');return response()->json($this->catalog()+['canManage'=>$this->can($r,'offers'),'offers'=>DB::table('offers')->orderByDesc('id')->get()->map(fn($o)=>$this->offerData($o))])->header('Cache-Control','private, no-store');}
    public function saveOffer(Request $r,?int $id=null){
        return $this->accounts->write($r,'offers.view','offers.manage',function($actor)use($r,$id){
            $old=$id?DB::table('offers')->where('id',$id)->lockForUpdate()->first():null;if($id)abort_unless($old,404);
            $d=$r->validate(['name'=>'required|string|max:100','description'=>'nullable|string|max:1000','type'=>'required|in:product,category,store,coupon,shipping,minimum,bogo,bundle,quantity','code'=>['nullable','required_if:type,coupon','regex:/^[A-Z0-9_-]{3,30}$/',Rule::unique('offers','coupon_code')->ignore($id)],'method'=>'required|in:percent,fixed','value'=>'required|numeric|min:0|max:999999999999','scope'=>'required|in:store,category,product','targets'=>'present|array|max:200','targets.*'=>'integer|distinct|min:1','buyQty'=>'required|integer|min:1|max:10000','rewardQty'=>'required|integer|min:1|max:10000','rewardProduct'=>'nullable|integer|min:1','rewardMethod'=>'required|in:free,percent','min'=>'required|numeric|min:0|max:999999999999','max'=>'required|numeric|min:0|max:999999999999','limit'=>'required|integer|min:0|max:100000000','once'=>'required|boolean','start'=>'required|date_format:Y-m-d\TH:i','end'=>'required|date_format:Y-m-d\TH:i|after:start','enabled'=>'required|boolean','visible'=>'required|boolean','art'=>'nullable|string|max:30']);
            $type=$d['type'];$scope=match($type){'product','bogo','quantity','bundle'=>'product','category'=>'category','coupon'=>$d['scope'],default=>'store'};
            $catalog=$this->catalog();$allowed=array_column($catalog[$scope==='category'?'categories':'products'],'id');$targets=$scope==='store'?[]:array_map('intval',$d['targets']);
            $this->need($scope==='store'||(count($targets)>0&&!array_diff($targets,$allowed)),'targets','اختاري المنتجات أو الأقسام المتاحة.');
            $method=match($type){'bundle'=>'fixed','bogo','quantity','shipping'=>'percent',default=>$d['method']};
            $this->need($type==='shipping'||($type==='bogo'&&$d['rewardMethod']==='free')||($d['value']>0&&($method==='fixed'||$d['value']<=100)),'value','قيمة الخصم غير صحيحة.');
            $this->need($type!=='minimum'||$d['min']>0,'min','حددي الحد الأدنى للطلب.');
            $this->need($type!=='bundle'||count($targets)>=2,'targets','اختاري قطعتين مختلفتين على الأقل.');
            $this->need($type!=='bogo'||in_array((int)($d['rewardProduct']??0),array_column($catalog['products'],'id'),true),'rewardProduct','اختاري قطعة الهدية.');
            if($old){
                $this->need(!in_array($this->rules->code($old->status_id),['archived','ended'],true),'offer','استعيدي العرض أو أنشئي نسخة جديدة.');
                $this->need(!$d['limit']||$d['limit']>=$this->engine->used($id,true)->count(),'limit','الحد أقل من الاستخدامات المسجلة.');
            }
            $art=$d['art']??'auto';$art=preg_match('/^p([0-9]+)$/',$art,$m)&&in_array((int)$m[1],array_column($catalog['products'],'id'),true)?$art:'auto';
            $row=['name'=>$d['name'],'description'=>$d['description']??null,'offer_type'=>$type,'discount_type'=>$method,'discount_value'=>$type==='shipping'?0:$d['value'],'coupon_code'=>$type==='coupon'?$d['code']:null,'minimum_order'=>$d['min'],'maximum_discount'=>$d['max']?:null,'buy_quantity'=>$d['buyQty'],'reward_quantity'=>$d['rewardQty'],'reward_method'=>$d['rewardMethod'],'reward_value'=>$d['value'],'bundle_price'=>$type==='bundle'?$d['value']:null,'usage_limit'=>$d['limit']?:null,'once_per_customer'=>$d['once'],'starts_at'=>$this->date($d['start']),'ends_at'=>$this->date($d['end']),'status_id'=>$this->rules->id('offers',$d['enabled']?'active':'paused'),'is_visible'=>$d['visible'],'artwork_path'=>$art,'updated_at'=>now()];
            if($old)DB::table('offers')->where('id',$id)->update($row);else $id=DB::table('offers')->insertGetId($row+['code'=>'OF-'.Str::uuid(),'created_by'=>$actor->id,'created_at'=>now()]);
            DB::table('offer_products')->where('offer_id',$id)->delete();DB::table('offer_categories')->where('offer_id',$id)->delete();
            foreach($targets as $target)DB::table($scope==='category'?'offer_categories':'offer_products')->insert(['offer_id'=>$id,($scope==='category'?'category_id':'product_id')=>$target,'created_at'=>now(),'updated_at'=>now()]+($scope==='product'?['target_role'=>'buy']:[]));
            if($type==='bogo')DB::table('offer_products')->insert(['offer_id'=>$id,'product_id'=>$d['rewardProduct'],'target_role'=>'reward','created_at'=>now(),'updated_at'=>now()]);
            $this->rules->audit($r,$actor,'marketing.offer','offer',$id,'حفظ عرض');return ['ok'=>true];
        });
    }
    public function offerAction(Request $r,int $id){
        $d=$r->validate(['action'=>'required|in:toggle,end,archive,restore,delete']);
        return $this->accounts->write($r,'offers.view','offers.manage',function($actor)use($r,$id,$d){
            $o=DB::table('offers')->where('id',$id)->lockForUpdate()->first();abort_unless($o,404);$s=$this->rules->code($o->status_id);
            if($d['action']==='delete'){
                $this->need(!DB::table('offer_redemptions')->where('offer_id',$id)->exists()&&!DB::table('advertisements')->where('target_offer_id',$id)->exists(),'offer','العرض مرتبط بسجلات؛ استخدمي الأرشفة.');
                DB::table('offers')->where('id',$id)->delete();
            }else{
                $next=match($d['action']){'toggle'=>$s==='active'?'paused':'active','end'=>'ended','archive'=>'archived','restore'=>'paused'};
                $this->need($d['action']!=='toggle'||in_array($s,['active','paused'],true),'offer','لا يمكن تفعيل هذا العرض.');
                $this->need($d['action']!=='restore'||$s==='archived','offer','العرض غير مؤرشف.');
                DB::table('offers')->where('id',$id)->update(['status_id'=>$this->rules->id('offers',$next),'ended_at'=>$next==='ended'?now():null,'updated_at'=>now()]);
            }
            $this->rules->audit($r,$actor,'marketing.offer.state','offer',$id,'تغيير حالة العرض');return ['ok'=>true];
        });
    }
    private function adData($a):array {return ['id'=>(int)$a->id,'title'=>$a->title,'description'=>$a->description??'','type'=>$a->media_type,'media'=>asset($a->media_path),'fileName'=>basename($a->media_path),'dest'=>$a->destination_type,'target'=>(string)($a->target_product_id??$a->target_category_id??$a->target_offer_id??''),'cta'=>$a->button_text??'','device'=>$a->device_type,'start'=>$this->local($a->starts_at),'end'=>$this->local($a->ends_at),'enabled'=>$this->rules->code($a->status_id)==='active','views'=>(int)$a->impressions,'clicks'=>(int)$a->clicks];}
    public function ads(Request $r){$this->accounts->require($r->user(),'advertisements.view');return response()->json($this->catalog()+['canManage'=>$this->can($r,'advertisements'),'ads'=>DB::table('advertisements')->where('status_id','!=',$this->rules->id('advertisements','archived'))->orderByDesc('id')->get()->map(fn($a)=>$this->adData($a)),'offers'=>DB::table('offers')->where('status_id',$this->rules->id('offers','active'))->where('ends_at','>',now())->get(['id','name'])])->header('Cache-Control','private, no-store');}
    private function media(string $value,string $type,?string $old=null):string {
        if($old&&$value===asset($old))return $old;
        $this->need(strlen($value)<=2800000&&preg_match('~^data:[^;,]+;base64,([A-Za-z0-9+/=]+)$~D',$value,$m),'media','اختاري ملفًا صالحًا لا يتجاوز 2 ميجابايت.');
        $bytes=base64_decode($m[1],true);$this->need($bytes!==false&&strlen($bytes)<=2097152,'media','الملف غير صالح.');
        $mime=$type==='image'?(@getimagesizefromstring($bytes)['mime']??''):(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $ext=($type==='image'?['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif']:['video/mp4'=>'mp4','video/webm'=>'webm'])[$mime]??null;
        $this->need($ext,'media','نوع الملف غير مدعوم.');
        $dir=public_path('uploads/dar-marketing');if(!is_dir($dir)&&!mkdir($dir,0755,true)&&!is_dir($dir))abort(500,'تعذر إنشاء مجلد الوسائط.');
        $path='uploads/dar-marketing/'.Str::uuid().'.'.$ext;if(file_put_contents(public_path($path),$bytes,LOCK_EX)!==strlen($bytes))abort(500,'تعذر حفظ الملف.');return $path;
    }
    public function saveAd(Request $r,?int $id=null){
        return $this->accounts->write($r,'advertisements.view','advertisements.manage',function($actor)use($r,$id){
            $old=$id?DB::table('advertisements')->where('id',$id)->lockForUpdate()->first():null;if($id)abort_unless($old&&$this->rules->code($old->status_id)!=='archived',404);
            $d=$r->validate(['title'=>'required|string|max:100','description'=>'nullable|string|max:180','type'=>'required|in:image,video','media'=>'required|string|max:2800000','dest'=>'required|in:none,product,category,offer','target'=>'nullable|integer|min:1','cta'=>'nullable|string|max:100','device'=>'required|in:all,mobile,desktop','start'=>'required|date_format:Y-m-d\TH:i','end'=>'nullable|date_format:Y-m-d\TH:i|after:start','enabled'=>'required|boolean']);
            $cat=$this->catalog();$target=(int)($d['target']??0);$dest=$d['dest'];
            $valid=match($dest){'none'=>true,'product'=>in_array($target,array_column($cat['products'],'id'),true),'category'=>in_array($target,array_column($cat['categories'],'id'),true),'offer'=>DB::table('offers')->where('id',$target)->where('status_id',$this->rules->id('offers','active'))->exists()};
            $this->need($valid&&($dest==='none'||trim($d['cta']??'')!==''),'target','اختاري وجهة صالحة ونص الزر.');
            $row=['title'=>$d['title'],'description'=>$d['description']??null,'media_type'=>$d['type'],'media_path'=>$this->media($d['media'],$d['type'],$old&&$old->media_type===$d['type']?$old->media_path:null),'destination_type'=>$dest,'target_product_id'=>$dest==='product'?$target:null,'target_category_id'=>$dest==='category'?$target:null,'target_offer_id'=>$dest==='offer'?$target:null,'button_text'=>$d['cta']??null,'device_type'=>$d['device'],'starts_at'=>$this->date($d['start']),'ends_at'=>empty($d['end'])?null:$this->date($d['end']),'status_id'=>$this->rules->id('advertisements',$d['enabled']?'active':'paused'),'updated_at'=>now()];
            if($old)DB::table('advertisements')->where('id',$id)->update($row);else $id=DB::table('advertisements')->insertGetId($row+['created_by'=>$actor->id,'created_at'=>now()]);
            $this->rules->audit($r,$actor,'marketing.ad','advertisement',$id,'حفظ إعلان');return ['ok'=>true];
        });
    }
    public function adAction(Request $r,int $id){$d=$r->validate(['action'=>'required|in:toggle,delete']);return $this->accounts->write($r,'advertisements.view','advertisements.manage',function($actor)use($r,$id,$d){$a=DB::table('advertisements')->where('id',$id)->lockForUpdate()->first();abort_unless($a,404);$s=$this->rules->code($a->status_id);DB::table('advertisements')->where('id',$id)->update(['status_id'=>$this->rules->id('advertisements',$d['action']==='delete'?'archived':($s==='active'?'paused':'active')),'updated_at'=>now()]);$this->rules->audit($r,$actor,'marketing.ad.state','advertisement',$id,'تغيير حالة الإعلان');return ['ok'=>true];});}
    public function strip(Request $r){$this->accounts->require($r->user(),'advertisements.view');return ['data'=>$this->rules->setting('marketing.strip',['visible'=>false,'speed'=>20,'items'=>[]]),'canManage'=>$this->can($r,'advertisements')];}
    public function saveStrip(Request $r){return $this->accounts->write($r,'advertisements.view','advertisements.manage',function($actor)use($r){$d=$r->validate(['visible'=>'required|boolean','speed'=>'required|integer|min:5|max:90','items'=>'present|array|max:20','items.*.text'=>'required|string|max:160','items.*.icon'=>'required|in:gift,truck,shield-check,gift-fill,gem,stars,tag,heart,award,telephone']);$this->need(!$d['visible']||count($d['items'])>0,'items','أضيفي عبارة أو أوقفي الشريط.');$this->rules->put('marketing.strip',$d,$actor,'شريط الإعلانات','json');return ['ok'=>true];});}
    public function content(Request $r){$this->accounts->require($r->user(),'content.view');$data=[];foreach(['hero','why','contact','footer','navigation','reviews'] as $key){$value=$this->rules->setting('marketing.'.$key);if($value!==null)$data[$key]=$key==='hero'?$this->heroUrls($value):$value;}return ['data'=>$data,'destinations'=>\App\Services\Shared\Marketing\MarketingPublic::destinations(),'canManage'=>$this->can($r,'content')];}
    private function heroUrls(array $data):array {foreach($data['items']??[] as $i=>$slide)foreach(['desktop','mobile'] as $field)if(!empty($slide[$field]))$data['items'][$i][$field]=asset($slide[$field]);return $data;}
    public function saveContent(Request $r,string $section){
        return $this->accounts->write($r,'content.view','content.manage',function($actor)use($r,$section){
            $dest=Rule::in(array_merge(array_keys(\App\Services\Shared\Marketing\MarketingPublic::destinations()),['silver','plated','watches','rings','zircon']));
            $rules=match($section){
                'hero'=>['speed'=>'required|integer|min:1|max:90','items'=>'present|array|max:10','items.*.title'=>'required|string|max:150','items.*.subtitle'=>'nullable|string|max:150','items.*.eyebrow'=>'nullable|string|max:100','items.*.description'=>'nullable|string|max:500','items.*.button'=>'nullable|string|max:80','items.*.destination'=>['required','string',$dest],'items.*.desktop'=>'required|string|max:2800000','items.*.mobile'=>'nullable|string|max:2800000'],
                'why'=>['title'=>'required|string|max:150','description'=>'nullable|string|max:500','items'=>'present|array|max:12','items.*.title'=>'required|string|max:150','items.*.description'=>'required|string|max:500','items.*.icon'=>'required|in:gem,stars,tag,truck,gift,gift-fill,shield-check,heart,award,telephone,star'],
                'contact'=>['phone'=>'nullable|regex:/^[+0-9 ]{7,20}$/','whatsapp'=>'nullable|regex:/^[+0-9 ]{7,20}$/','email'=>'nullable|email|max:120','instagram'=>'nullable|url:https|max:500','tiktok'=>'nullable|url:https|max:500','facebook'=>'nullable|url:https|max:500','hours'=>'nullable|string|max:120','days'=>'nullable|string|max:120'],
                'navigation'=>['items'=>'required|array|min:1|max:6','items.*'=>'required|distinct|in:home,categories,new,best,offers,contact'],
                'reviews'=>[],
                'footer'=>['about'=>'nullable|string|max:1000','copyright'=>'nullable|string|max:120','groups'=>'required|array|max:4','groups.*.title'=>'required|string|max:100','groups.*.items'=>'present|array|max:20','groups.*.items.*.text'=>'required|string|max:100','groups.*.items.*.destination'=>['required','string',$dest]],
                default=>abort(404)
            };
            $d=$r->validate(($section==='navigation'?[]:['visible'=>'required|boolean'])+$rules);
            if($section==='navigation')$this->need(in_array('home',$d['items'],true),'items','الرئيسية يجب أن تبقى ظاهرة.');
            if(in_array($section,['hero','why'],true))$this->need(!$d['visible']||count($d['items']),'items','أضيفي عنصرًا أو أخفي القسم.');
            if($section==='hero'){
                $old=$this->rules->setting('marketing.hero',[]);$known=[];
                foreach($old['items']??[] as $slide)foreach(['desktop','mobile'] as $field)if(!empty($slide[$field]))$known[asset($slide[$field])]=$slide[$field];
                for($i=1;$i<=5;$i++)foreach(['desktop','mobile'] as $field)$known[asset('assets/images/front/banners/hero-'.$i.'-'.$field.'.webp')]='assets/images/front/banners/hero-'.$i.'-'.$field.'.webp';
                foreach($d['items'] as &$slide){
                    $src=$slide['desktop'];
                    $slide['desktop']=$known[$src]??$this->media($src,'image');
                    $mobile=$slide['mobile']??$src;
                    $slide['mobile']=$mobile===$src?$slide['desktop']:($known[$mobile]??$this->media($mobile,'image'));
                }unset($slide);
            }
            $this->rules->put('marketing.'.$section,$d,$actor,'محتوى المتجر','json');$this->rules->audit($r,$actor,'marketing.content','store_settings',0,'حفظ محتوى المتجر');return ['data'=>$section==='hero'?$this->heroUrls($d):$d];
        });
    }
}
