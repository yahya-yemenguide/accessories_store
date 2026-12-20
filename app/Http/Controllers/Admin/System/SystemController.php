<?php
namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Engagement\Media;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SystemController extends Controller
{
    public const REGIONS=['أمانة العاصمة','صنعاء','عدن','تعز','إب','الحديدة','حضرموت','ذمار','لحج','أبين','الضالع','شبوة','مأرب','الجوف','حجة','صعدة','عمران','المحويت','ريمة','البيضاء','المهرة','سقطرى'];
    public const PAGES=['about','faq','privacy','terms','shipping','returns'];
    public function __construct(private AccountManager $accounts,private SalesRules $rules,private Media $media){}
    private function perm(string $k):string{return match($k){'identity'=>'settings','delivery'=>'delivery','financial'=>'financial_settings','pages'=>'pages','notifications'=>'notifications',default=>abort(404)};}
    private function put(string $key,mixed $data,$actor,string $type='json'):void{
        $this->rules->put($key,$data,$actor,'إعدادات المتجر',$type);
        if(str_starts_with($key,'notifications.')||str_starts_with($key,'backup.'))DB::table('store_settings')->where('setting_key',$key)->update(['is_public'=>false]);
    }
    private const NOTICE_TEMPLATES=[
        'order.created'=>['الطلبات','طلب جديد','الطلب {order_number}',['order_number']],
        'payment.submitted'=>['التحويلات','تحويل مالي جديد','رقم الحوالة {transfer_reference}',['transfer_reference','order_number']],
        'inventory.low'=>['المخزون','انخفاض المخزون','{product_name} — المتبقي {available_quantity}',['product_name','available_quantity']],
        'return.created'=>['المرتجعات','طلب استبدال أو استرجاع','رقم {return_number}',['return_number']],
        'message.received'=>['المحادثات','رسالة جديدة','رسالة من عميلة — رقم {message_id}',['message_id']],
        'review.created'=>['التقييمات','تقييم جديد','تقييم رقم {review_id}',['review_id']],
    ];
    private function noticeTemplates():array
    {
        $rows=DB::table('notification_templates')->where('channel','database')->where('recipient_type','admin')->get()->keyBy('event_code');
        $out=[];foreach(self::NOTICE_TEMPLATES as $event=>[$label,$title,$body,$variables]){
            $row=$rows->get($event);
            $out[]=['event'=>$event,'label'=>$label,'title'=>$row?->title_template??$title,'body'=>$row?->body_template??$body,'active'=>(bool)($row?->is_active??false),'variables'=>$variables];
        }return $out;
    }
    public function read(Request $r,string $kind)
    {
        $this->accounts->require($r->user(),$this->perm($kind).'.view');
        $data=$this->get($kind);return ['data'=>$data,'version'=>hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR))]+($kind==='notifications'?['templates'=>$this->noticeTemplates()]:[]);
    }
    public function get(string $kind):array
    {
        if($kind==='identity')return app(\App\Services\Shared\System\StoreIdentity::class)->data();
        if($kind==='pages')return collect(self::PAGES)->mapWithKeys(fn($p)=>[$p=>$this->rules->setting('pages.'.$p,[])])->all();
        if($kind==='notifications')return $this->rules->setting('notifications.admin',[]);
        if($kind==='delivery'){
            $regions=DB::table('delivery_regions')->get();$areas=DB::table('delivery_areas')->get()->groupBy('region_id');$out=[];$flat=$this->rules->setting('delivery.flat_fee');
            foreach(array_unique(array_merge(self::REGIONS,$regions->pluck('name')->all())) as $name){
                $r=$regions->firstWhere('name',$name);$out[$name]=['enabled'=>(bool)($r->is_active??false),'fee'=>(float)($flat??$r->delivery_fee??0),'areas'=>$r?$areas->get($r->id,collect())->map(fn($a)=>['name'=>$a->name,'fee'=>(float)($flat??$a->delivery_fee??$r->delivery_fee),'enabled'=>(bool)$a->is_active])->all():[]];
            }return ['delivery'=>(bool)$this->rules->setting('delivery.enabled',false),'pickup'=>(bool)$this->rules->setting('pickup.enabled',false),'pickupAddress'=>$this->rules->setting('pickup.location',''),'custom'=>(bool)$this->rules->setting('delivery.custom_schedule',false),'days'=>$this->rules->setting('delivery.days',[0,1,2,3,4,5,6]),'open'=>$this->rules->setting('delivery.open','08:00'),'close'=>$this->rules->setting('delivery.close','23:59'),'regions'=>$out,'lifecycle'=>array_intersect_key(app(\App\Services\Shared\Sales\SalesPolicy::class)->data(),array_flip(['reviewHours','returnDays']))];
        }
        if($kind==='financial'){
            $w=DB::table('wallets')->orderBy('id')->get();$a=DB::table('wallet_accounts')->orderBy('id')->get();
            $removed=$this->rules->setting('financial.archived',['wallets'=>[],'accounts'=>[]]);
            return ['wallets'=>$w->reject(fn($v)=>in_array((string)$v->id,$removed['wallets']??[],true))->map(fn($v)=>['id'=>(string)$v->id,'name'=>$v->name,'logo'=>$v->logo?(str_starts_with($v->logo,'wallets/')?$this->media->url($v->logo):asset($v->logo)):'','active'=>(bool)$v->is_active])->values()->all(),'accounts'=>$a->reject(fn($v)=>in_array((string)$v->id,$removed['accounts']??[],true))->map(fn($v)=>['id'=>(string)$v->id,'wallet'=>(string)$v->wallet_id,'name'=>$v->account_name,'number'=>$v->account_number,'active'=>(bool)$v->is_active])->values()->all(),'rates'=>$this->rules->setting('financial.rates',['currency'=>'YER','auto'=>false]),'ratesConfigured'=>app(\App\Services\Admin\System\ExchangeRates::class)->configured(),'payment'=>$this->rules->paymentModes()+['plan'=>app(\App\Services\Shared\Sales\PaymentPlan::class)->settings()]];
        }abort(404);
    }
    public function save(Request $r,string $kind)
    {
        $perm=$this->perm($kind);
        return $this->accounts->write($r,$perm.'.view',$perm.'.manage',function($actor)use($r,$kind){
            if(in_array($kind,['financial','delivery'],true)){if($kind==='financial')DB::table('store_settings')->where('setting_key','financial.rates')->lockForUpdate()->first();$version=$r->validate(['version'=>'required|string|size:64'])['version'];$current=hash('sha256',json_encode($this->get($kind),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));abort_unless(hash_equals($current,$version),409,'عُدلت الإعدادات من جلسة أخرى. أعيدي تحميل الصفحة.');}
            if($kind==='identity'){
                $d=$r->validate(['name'=>'required|string|max:100','subtitle'=>'nullable|string|max:100','tagline'=>'nullable|string|max:150','logo'=>'nullable|string|max:2800000','icon'=>'nullable|string|max:2800000']);
                $oldIdentity=\App\Services\Shared\System\StoreIdentity::current();
                $this->put('identity.store_name',trim($d['name']),$actor,'string');if(array_key_exists('subtitle',$d))$this->put('identity.store_subtitle',trim($d['subtitle']??''),$actor,'string');
                if(array_key_exists('tagline',$d))$this->put('identity.tagline',trim($d['tagline']??''),$actor,'string');
                foreach(['logo','icon'] as $k)if(!empty($d[$k])&&str_starts_with($d[$k],'data:'))$this->put('identity.'.$k,$this->media->store($d[$k],'identity'),$actor,'string');
                \App\Services\Shared\System\StoreIdentity::invalidate();
                $newIdentity=\App\Services\Shared\System\StoreIdentity::current();
                // Refresh previously saved stock copy without rewriting custom editorial or historical content.
                $why=$this->rules->setting('marketing.why',[]);
                if(is_array($why)&&in_array($why['title']??null,['لماذا تختارين '.$oldIdentity['name'].'؟','لماذا تختارين دار الكردي؟'],true)){
                    $why['title']='لماذا تختارين '.$newIdentity['name'].'؟';$this->put('marketing.why',$why,$actor);
                }
                $footer=$this->rules->setting('marketing.footer',[]);
                $suffix='، وجهتك لاختيار الإكسسوارات والقطع الأنيقة التي تعكس ذوقك وتكمّل إطلالتك.';
                if(is_array($footer)&&in_array($footer['about']??null,[$oldIdentity['full_name'].$suffix,'دار الكردي للإكسسوارات'.$suffix],true)){
                    $footer['about']=$newIdentity['full_name'].$suffix;$this->put('marketing.footer',$footer,$actor);
                }
                $shipping=$this->rules->setting('pages.shipping',[]);
                $changed=false;
                if(is_array($shipping))foreach($shipping as &$row){
                    if(is_array($row)&&in_array($row['title']??null,['من '.$oldIdentity['name'].' إلى بابك','من دار الكردي إلى بابك'],true)){
                        $row['title']='من '.$newIdentity['name'].' إلى بابك';$changed=true;
                    }
                }unset($row);
                if($changed)$this->put('pages.shipping',$shipping,$actor);
            }elseif($kind==='pages'){
                $d=$r->validate(['page'=>'required|in:'.implode(',',self::PAGES),'rows'=>'present|array|max:50','rows.*.title'=>'required|string|max:200','rows.*.text'=>'required|string|max:4000']);
                $this->put('pages.'.$d['page'],$d['rows'],$actor);
            }elseif($kind==='notifications'){
                $d=$r->validate(['prefs'=>'required|array','prefs.*'=>'boolean','templates'=>'sometimes|array|max:7','templates.*.event'=>'required|string|distinct|in:'.implode(',',array_keys(self::NOTICE_TEMPLATES)),'templates.*.title'=>'required|string|max:255','templates.*.body'=>'required|string|max:1000','templates.*.active'=>'required|boolean']);$allowed=array_map(fn($k)=>'admin.'.$k,['orders','payments','stock','returns','messages','reviews']);
                $this->put('notifications.admin',array_intersect_key($d['prefs'],array_flip($allowed)),$actor);
                foreach($d['templates']??[] as $template){
                    $event=$template['event'];[$label,$title,$body,$vars]=self::NOTICE_TEMPLATES[$event];
                    preg_match_all('/\{([^{}]+)\}/',$template['title'].' '.$template['body'],$matches);
                    abort_if(array_diff($matches[1],$vars),422,'يحتوي قالب الإشعار على متغير غير مدعوم.');
                    $key=['event_code'=>$event,'channel'=>'database','recipient_type'=>'admin'];
                    $row=['name'=>$label,'title_template'=>$template['title'],'body_template'=>$template['body'],'available_variables'=>json_encode($vars,JSON_THROW_ON_ERROR),'is_active'=>$template['active'],'updated_by'=>$actor->id,'updated_at'=>now()];
                    if(DB::table('notification_templates')->where($key)->exists())DB::table('notification_templates')->where($key)->update($row);
                    else DB::table('notification_templates')->insert($key+$row+['created_at'=>now()]);
                }
            }elseif($kind==='delivery'){
                $d=$r->validate(['delivery'=>'required|boolean','pickup'=>'required|boolean','pickupAddress'=>'nullable|string|max:180','custom'=>'required|boolean','days'=>'required|array|min:1|max:7','days.*'=>'integer|between:0,6','open'=>'required|date_format:H:i','close'=>'required|date_format:H:i|after:open','lifecycle'=>'sometimes|array:reviewHours,returnDays','lifecycle.reviewHours'=>'required_with:lifecycle|integer|min:0|max:720','lifecycle.returnDays'=>'required_with:lifecycle|integer|min:0|max:365','regions'=>'required|array|max:30','regions.*.enabled'=>'required|boolean','regions.*.fee'=>'required|numeric|min:0|max:1000000','regions.*.areas'=>'present|array|max:80','regions.*.areas.*.name'=>'required|string|max:80','regions.*.areas.*.fee'=>'required|numeric|min:0|max:1000000','regions.*.areas.*.enabled'=>'required|boolean']);
                if(isset($d['lifecycle'])){
                    $policy=app(\App\Services\Shared\Sales\SalesPolicy::class);$current=$policy->data();
                    $hours=(int)$d['lifecycle']['reviewHours'];$days=(int)$d['lifecycle']['returnDays'];
                    if($hours!==$current['reviewHours']||$days!==$current['returnDays']){
                        abort_unless($this->accounts->owner($actor),403,'سياسة الطلبات والاسترجاع من صلاحيات المالك فقط.');
                        $policy->save($hours,$days);
                    }
                }
                abort_unless($d['delivery']||$d['pickup'],422,'فعّلي طريقة استلام واحدة على الأقل.');
                abort_if($d['pickup']&&!trim($d['pickupAddress']??''),422,'أدخلي عنوان الاستلام.');
                abort_if($d['delivery']&&!collect($d['regions'])->contains(fn($v)=>$v['enabled']),422,'فعّلي محافظة واحدة على الأقل.');
                $valid=array_unique(array_merge(self::REGIONS,DB::table('delivery_regions')->pluck('name')->all()));$fees=[];
                foreach($d['regions'] as $name=>$v){
                    abort_unless(in_array($name,$valid,true),422);
                    $row=DB::table('delivery_regions')->where('name',$name)->first();
                    $values=['name'=>$name,'is_active'=>$v['enabled'],'delivery_fee'=>$v['fee'],'updated_at'=>now()];
                    if($row){$id=$row->id;DB::table('delivery_regions')->where('id',$id)->update($values);}else $id=DB::table('delivery_regions')->insertGetId($values+['code'=>'ye-'.substr(hash('sha256',$name),0,16),'created_at'=>now()]);
                    if($v['enabled'])$fees[]=(float)$v['fee'];
                    $names=[];foreach($v['areas'] as $a){$n=trim($a['name']);abort_if(in_array($n,$names,true)||!$n,422,'اسم المنطقة مكرر.');$names[]=$n;DB::table('delivery_areas')->updateOrInsert(['region_id'=>$id,'name'=>$n],['delivery_fee'=>$a['fee'],'is_active'=>$a['enabled'],'updated_at'=>now()]);if($a['enabled']&&$v['enabled'])$fees[]=(float)$a['fee'];}
                    DB::table('delivery_areas')->where('region_id',$id)->whereNotIn('name',$names)->update(['is_active'=>false,'updated_at'=>now()]);
                }
                foreach(['delivery.enabled'=>$d['delivery'],'pickup.enabled'=>$d['pickup'],'pickup.location'=>trim($d['pickupAddress']??''),'delivery.custom_schedule'=>$d['custom'],'delivery.days'=>array_values(array_unique($d['days'])),'delivery.open'=>$d['open'],'delivery.close'=>$d['close'],'delivery.flat_fee'=>count(array_unique($fees))===1?reset($fees):null] as $key=>$v)$this->put($key,$v,$actor,is_bool($v)?'boolean':(is_string($v)?'string':'json'));
            }else{
                $d=$r->validate(['wallets'=>'present|array|max:100','wallets.*.id'=>'required|string|max:100','wallets.*.name'=>'required|string|max:70','wallets.*.logo'=>'nullable|string|max:2800000','wallets.*.active'=>'required|boolean','accounts'=>'present|array|max:200','accounts.*.id'=>'required|string|max:100','accounts.*.wallet'=>'required|string|max:100','accounts.*.name'=>'required|string|max:80','accounts.*.number'=>'required|regex:/^[0-9]{1,9}$/','accounts.*.active'=>'required|boolean','rates'=>'required|array','rates.currency'=>'required|in:YER,SAR,USD','rates.auto'=>'required|boolean','rates.northUsd'=>'nullable|numeric|min:0.01|max:100000','rates.northSar'=>'nullable|numeric|min:0.01|max:100000','rates.southUsd'=>'nullable|numeric|min:0.01|max:100000','rates.southSar'=>'nullable|numeric|min:0.01|max:100000','payment'=>'sometimes|array','payment.cash'=>'required_with:payment|boolean','payment.transferEnabled'=>'required_with:payment|boolean','payment.plan'=>'sometimes|array:shipping,deposit,depositType,depositValue,hours,refusalLimit,retainDelivery','payment.plan.shipping'=>'required_with:payment.plan|boolean','payment.plan.deposit'=>'required_with:payment.plan|boolean','payment.plan.depositType'=>'required_with:payment.plan|in:percent,fixed','payment.plan.depositValue'=>['required_with:payment.plan','regex:/^\d{1,10}(?:\.\d{1,2})?$/'],'payment.plan.hours'=>'required_with:payment.plan|integer|min:1|max:720','payment.plan.refusalLimit'=>'required_with:payment.plan|integer|min:0|max:20','payment.plan.retainDelivery'=>'required_with:payment.plan|boolean']);
                abort_if($d['rates']['auto']&&!app(\App\Services\Admin\System\ExchangeRates::class)->configured(),422,'مصدر أسعار الصرف التلقائي غير مربوط. استخدمي الأسعار اليدوية.');
                $map=[];$walletIds=[];$accountIds=[];
                foreach($d['wallets'] as $w){
                    abort_if(isset($map[$w['id']]),422);
                    $old=ctype_digit($w['id'])?DB::table('wallets')->where('id',$w['id'])->first():null;
                    $logo=$w['logo']??null;$path=$logo&&str_starts_with($logo,'data:')?$this->media->store($logo,'wallets'):($old->logo??null);
                    $values=['name'=>$w['name'],'logo'=>$path,'is_active'=>$w['active'],'updated_at'=>now()];
                    if($old){DB::table('wallets')->where('id',$old->id)->update($values);$id=$old->id;}else $id=DB::table('wallets')->insertGetId($values+['code'=>'wallet-'.Str::random(16),'created_at'=>now()]);
                    $map[$w['id']]=$id;$walletIds[]=$id;
                }
                foreach($d['accounts'] as $a){
                    abort_unless(isset($map[$a['wallet']]),422,'المحفظة غير متاحة.');$wid=$map[$a['wallet']];
                    $existing=ctype_digit($a['id'])?DB::table('wallet_accounts')->where('id',$a['id'])->first():null;
                    $duplicate=DB::table('wallet_accounts')->where('wallet_id',$wid)->where('account_number',$a['number']);if($existing)$duplicate->where('id','!=',$existing->id);
                    if(!$existing)$existing=$duplicate->first();else abort_if($duplicate->exists(),422,'الحساب موجود مسبقًا.');
                    if($existing&&((string)$existing->account_number!==$a['number']||(int)$existing->wallet_id!==$wid)){
                        abort_if(DB::table('orders')->whereNotNull('payment_plan')->where('payment_plan->wallet->id',(int)$existing->id)->exists(),422,'هذا الحساب مرتبط بطلبات سابقة. أضيفي حسابًا جديدًا بدل تغيير رقمه.');
                    }
                    $values=['wallet_id'=>$wid,'account_name'=>$a['name'],'account_number'=>$a['number'],'is_active'=>$a['active'],'updated_at'=>now()];
                    if($existing){DB::table('wallet_accounts')->where('id',$existing->id)->update($values);$id=$existing->id;}else $id=DB::table('wallet_accounts')->insertGetId($values+['created_at'=>now()]);
                    $accountIds[]=$id;
                }
                $aw=DB::table('wallets')->whereNotIn('id',$walletIds)->pluck('id')->map(fn($id)=>(string)$id)->all();$aa=DB::table('wallet_accounts')->whereNotIn('id',$accountIds)->pluck('id')->map(fn($id)=>(string)$id)->all();
                DB::table('wallets')->whereIn('id',$aw)->update(['is_active'=>false,'updated_at'=>now()]);DB::table('wallet_accounts')->whereIn('id',$aa)->update(['is_active'=>false,'updated_at'=>now()]);
                if(isset($d['payment'])){
                    abort_if(($d['payment']['transferEnabled']||($d['payment']['plan']['shipping']??false)||($d['payment']['plan']['deposit']??false))&&!$this->rules->paymentModes()['walletReady'],422,'فعّلي محفظة وحساب استقبال صالحًا قبل تفعيل التحويل.');
                    $this->rules->put('payment.cash_enabled',(bool)$d['payment']['cash'],$actor,'تفعيل الدفع نقدًا','boolean');
                    $this->rules->put('payment.transfer_enabled',(bool)$d['payment']['transferEnabled'],$actor,'تفعيل الدفع بالتحويل','boolean');
                    if(isset($d['payment']['plan'])){
                        $plan=$d['payment']['plan'];
                        $value=$this->rules->minor($plan['depositValue']);
                        abort_if($value===0||($plan['depositType']==='percent'&&($value>9900||$value%100!==0)),422,'العربون النسبي من 1 إلى 99 بالمئة دون كسور، أو مبلغ ثابت موجب.');
                        $plan['depositValue']=$plan['depositType']==='percent'?(string)intdiv($value,100):$this->rules->amount($value);
                        $this->put('payment.plan',$plan,$actor);
                    }
                }
                $this->put('financial.archived',['wallets'=>$aw,'accounts'=>$aa],$actor);$oldRates=$this->rules->setting('financial.rates',['currency'=>'YER','auto'=>false]);$allowed=['currency','auto','northUsd','northSar','southUsd','southSar'];
                $rates=array_intersect_key($d['rates'],array_flip($allowed));
                $previous=array_intersect_key($oldRates,array_flip($allowed));
                if($previous!=$rates){
                    $changed=false;
                    foreach(['northUsd','northSar','southUsd','southSar'] as $k)if(($previous[$k]??null)!=($rates[$k]??null))$changed=true;
                    $next=$changed?array_merge($rates,['source'=>'manual','updated'=>now()->toISOString()]):array_replace($oldRates,$rates);
                    $this->put('financial.rates',$next,$actor);
                }
            }
            $this->rules->audit($r,$actor,'system.'.$kind,'store_settings',0,'تحديث إعدادات النظام');
            $data=$this->get($kind);return ['data'=>$data,'version'=>hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR))]+($kind==='notifications'?['templates'=>$this->noticeTemplates()]:[]);
        });
    }
    public function refreshRates(Request $r){
        return $this->accounts->write($r,'financial_settings.view','financial_settings.manage',function($actor)use($r){
            try{app(\App\Services\Admin\System\ExchangeRates::class)->refresh();}
            catch(\RuntimeException $e){abort(422,$e->getMessage());}
            $this->rules->audit($r,$actor,'system.rates_refresh','store_settings',0,'تحديث أسعار الصرف');
            $data=$this->get('financial');return ['data'=>$data,'version'=>hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR))];
        });
    }
    public function publicMedia(string $encoded){$path=base64_decode(strtr($encoded,'-_','+/'),true);abort_unless($path&&preg_match('~^(identity|wallets)/~',$path),404);return $this->media->response($path);}
}
