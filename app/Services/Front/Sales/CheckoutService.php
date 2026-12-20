<?php
namespace App\Services\Front\Sales;

use App\Models\User;
use App\Services\Shared\Sales\{SalesRules,PaymentPlan};
use App\Services\Shared\Catalog\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

final class CheckoutService
{
    public function __construct(private SalesRules $rules,private CartService $cart,private \App\Services\Shared\Marketing\OfferEngine $offers,private PaymentPlan $plans){}
    /** Contact details are sourced only from the account, never from checkout input. */
    private function contact(object $user): ?array {
        $name=trim((string)$user->name);
        $phone=trim((string)($user->phone??''));
        if(preg_match('/\A[0-9]{9}\z/D',$phone))$phone='+967'.$phone;
        if($name===''||mb_strlen($name)>150||!preg_match('/\A\+[1-9][0-9]{6,14}\z/D',$phone))return null;
        if(str_starts_with($phone,'+967')&&!preg_match('/\A\+967[0-9]{9}\z/D',$phone))return null;
        return ['name'=>$name,'phone'=>$phone];
    }

    /** Reuse an identical address or save a new one under the locked customer row. */
    private function saveDeliveryAddress(int $uid,int $region,?int $area,array $address,?string $label): int {
        $q=DB::table('customer_addresses')->where('user_id',$uid);
        $existing=(clone $q)->where('region_id',$region)->where('area_id',$area)->orderByDesc('is_default')->orderBy('id')->get()
            ->first(function($row)use($address){
                foreach(['city','district','street','landmark','notes','building','floor','apartment'] as $field){
                    if(trim((string)($row->$field??''))!==trim((string)($address[$field]??'')))return false;
                }
                return true;
            });
        if($existing)return (int)$existing->id;
        if((clone $q)->count()>=30)$this->rules->fail('وصلتِ إلى 30 عنوانًا. اختاري عنوانًا محفوظًا أو احذفي عنوانًا من ملفكِ الشخصي.','savedAddress');
        return (int)DB::table('customer_addresses')->insertGetId($address+[
            'user_id'=>$uid,'label'=>trim((string)$label)?:'عنوان التوصيل','country'=>'اليمن',
            'region_id'=>$region,'area_id'=>$area,'is_default'=>!(clone $q)->exists(),'created_at'=>now(),'updated_at'=>now(),
        ]);
    }

    private function validateDeliveryAddress(array $address): void {
        if(!trim((string)($address['city']??''))||!trim((string)($address['district']??'')))
            $this->rules->fail('أكملي المدينة والحي في عنوان التوصيل.','city');
        if(!trim((string)($address['street']??''))&&!trim((string)($address['landmark']??'')))
            $this->rules->fail('أدخلي الشارع أو أقرب معلم، أو حدّثي عنوانكِ المحفوظ.','street');
    }

    public function data(Request $r):array {
        $u=$r->user();$this->cart->mergeGuest($r);
        $choices=$this->rules->choices();
        // Only show wallet labels until a priced, reserved order exists.
        $choices['wallets']=$choices['wallets']->map(fn($w)=>['id'=>$w->id,'name'=>$w->name,'logo_url'=>$w->logo_url]);
        return $choices+['items'=>$this->cart->state($r)['items'],'profileComplete'=>$this->contact($u)!==null,
            'addresses'=>DB::table('customer_addresses')->where('user_id',$u->id)->whereIn('region_id',DB::table('delivery_regions')->where('is_active',true)->select('id'))->where(fn($q)=>$q->whereNull('area_id')->orWhereIn('area_id',DB::table('delivery_areas')->where('is_active',true)->select('id')))->orderByDesc('is_default')->get()];
    }
    public function quote(Request $r,array $d):array {
        $u=$r->user();$items=$this->cart->state($r)['items'];$rows=[];$subtotal=0;
        foreach($items as $i)if($i['selected']){
            if(!$i['product_id']||$i['qty']<1||$i['qty']>$i['available'])$this->rules->fail('راجعي توفر القطع في الحقيبة.');
            $unit=$this->rules->minor($i['price']);if($unit>intdiv(99999999999999,max(1,(int)$i['qty'])))$this->rules->fail('قيمة الطلب تتجاوز الحد المسموح.');$rows[]=['product'=>$i['product_id'],'category'=>DB::table('products')->where('id',$i['product_id'])->value('category_id'),'qty'=>$i['qty'],'unit'=>$unit];$subtotal+=$unit*$i['qty'];if($subtotal>99999999999999)$this->rules->fail('قيمة الطلب تتجاوز الحد المسموح.');
        }
        if(!$rows||$subtotal>99999999999999)$this->rules->fail('راجعي محتويات الحقيبة.');
        $fee=0;
        if(($d['deliveryMethod']??'')==='delivery'){
            $saved=null;
            if(!empty($d['savedAddress'])){
                $saved=DB::table('customer_addresses')->where('user_id',$u->id)->where('id',$d['savedAddress'])->first();
                if(!$saved)$this->rules->fail('العنوان المحفوظ غير متاح.','savedAddress');
            }
            $region=$saved?$saved->region_id:($d['governorate']??null);
            $area=$saved?$saved->area_id:($d['area']??null);
            if($region)$fee=$this->rules->fee((int)$region,$area?(int)$area:null);
        }
        $q=$this->offers->quote($u->id,$rows,$fee,$d['coupon']??'');
        $plans=$this->plans->options((int)$u->id,$d['deliveryMethod']??'',(int)$q['total'],$fee-$q['shipping']);
        return ['plans'=>$plans,'planVersion'=>$this->plans->version($plans),'subtotal'=>$this->rules->amount($subtotal),'discount'=>$this->rules->amount($q['discount']),'shipping_discount'=>$this->rules->amount($q['shipping']),'fee'=>$this->rules->amount($fee-$q['shipping']),'total'=>$this->rules->amount($q['total']),'offer'=>$q['offer']->name??null,'paymentOptions'=>$this->rules->paymentModes()];
    }
    public function submit(Request $r,array $d):object {
        $u=$r->user();$this->cart->mergeGuest($r);$proof=null;
        if(in_array($d['payMode'],['transfer','shipping','deposit'],true)&&$r->hasFile('paymentProof')){$proof=$r->file('paymentProof')->store('sales/proofs','local');if(!$proof)$this->rules->fail('تعذر حفظ إثبات الحوالة.');}
        try{
            $result=DB::transaction(function()use($u,$d,$proof){
                $account=DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
                $key=hash('sha256',$u->id.':'.$d['key']);
                if($prior=DB::table('orders')->where('user_id',$u->id)->where('idempotency_key',$key)->first())return [$prior,false];
                $contact=$account?$this->contact($account):null;
                if(!$contact)$this->rules->fail('أكملي الاسم ورقم الهاتف الصحيح من الملف الشخصي قبل إتمام الطلب.','profile');
                $opts=$this->rules->choices();
                $delivery=$d['deliveryMethod'];$method=$d['payMode'];
                if(!$opts[$delivery])$this->rules->fail('طريقة الاستلام غير متاحة حاليًا.','deliveryMethod');
                
                $cart=DB::table('carts')->where('user_id',$u->id)->where('status_id',$this->rules->id('carts','active'))->orderByDesc('id')->lockForUpdate()->first();
                if(!$cart)$this->rules->fail('الحقيبة فارغة.');
                $lines=DB::table('cart_items')->where('cart_id',$cart->id)->where('is_selected',true)->orderBy('variant_id')->lockForUpdate()->get();
                if($lines->isEmpty())$this->rules->fail('اختاري قطعًا من الحقيبة.');
                $rows=[];$quoteRows=[];$subtotal=0;
                foreach($lines as $line){
                    $v=DB::table('product_variants')->where('id',$line->variant_id)->lockForUpdate()->first();
                    $product=$v?($this->rules->catalog->products(true,(int)$v->product_id)[0]??null):null;
                    $option=$product?collect($product['variants'])->firstWhere('id',(int)$v->id):null;
                    if(!$option||$line->quantity<1||$line->quantity>$option['available'])$this->rules->fail('إحدى القطع المختارة غير متاحة بالكمية المطلوبة.');
                    $p=DB::table('products')->where('id',$v->product_id)->first();
                    $price=$this->rules->minor($v->selling_price??$p->selling_price);$cost=$this->rules->minor($v->cost_price??$p->cost_price);
                    // Bounds check before arithmetic to avoid integer overflow.
                    if($price>intdiv(99999999999999,max(1,(int)$line->quantity)))$this->rules->fail('قيمة الطلب تتجاوز الحد المسموح.');
                    $total=$price*(int)$line->quantity;$subtotal+=$total;
                    if($subtotal>99999999999999)$this->rules->fail('قيمة الطلب تتجاوز الحد المسموح.');
                    $image=DB::table('product_images')->where('product_id',$v->product_id)->where(fn($q)=>$q->where('variant_id',$v->id)->orWhereNull('variant_id'))->orderByRaw('CASE WHEN variant_id IS NOT NULL THEN 0 ELSE 1 END')->orderByDesc('is_primary')->value('image_path');
                    $quoteRows[]=['product'=>$v->product_id,'category'=>$p->category_id,'qty'=>(int)$line->quantity,'unit'=>$price];
                    $rows[]=['variant_id'=>$v->id,'product_name'=>$product['name'],'sku_snapshot'=>$v->sku,'color_name'=>$option['color'],'size_name'=>$option['size'],'image_path_snapshot'=>$image,'quantity'=>$line->quantity,'unit_cost'=>$this->rules->amount($cost),'unit_price'=>$this->rules->amount($price),'discount_amount'=>0,'line_total'=>$this->rules->amount($total),'is_gift'=>false,'created_at'=>now(),'updated_at'=>now()];
                }
                $fee=0;$address=null;$addressId=null;$region=null;$area=null;$pickup=null;
                if($delivery==='delivery'){
                    if(!empty($d['savedAddress'])){
                        $saved=DB::table('customer_addresses')->where('user_id',$u->id)->where('id',$d['savedAddress'])->first();if(!$saved)$this->rules->fail('العنوان غير موجود.');
                        $region=(int)$saved->region_id;$area=$saved->area_id;$addressId=$saved->id;
                        $address=['city'=>$saved->city,'district'=>$saved->district,'street'=>$saved->street,'landmark'=>$saved->landmark,'building'=>$saved->building,'floor'=>$saved->floor,'apartment'=>$saved->apartment,'notes'=>$saved->notes];
                    }else{
                        $region=(int)($d['governorate']??0);$area=!empty($d['area'])?(int)$d['area']:null;
                        $address=['city'=>trim((string)($d['city']??'')),'district'=>trim((string)($d['district']??'')),
                            'street'=>trim((string)($d['street']??''))?:null,'landmark'=>trim((string)($d['landmark']??''))?:null,
                            'notes'=>trim((string)($d['addressExtra']??''))?:null];
                    }
                    $this->validateDeliveryAddress($address);
                    $fee=$this->rules->fee($region,$area?(int)$area:null);
                    if(!$area&&DB::table('delivery_areas')->where('region_id',$region)->where('is_active',true)->exists())$this->rules->fail('اختاري منطقة التوصيل المعتمدة أو حدّثي عنوانكِ المحفوظ.','area');
                    if($area&&!DB::table('delivery_areas')->where('id',$area)->where('region_id',$region)->where('is_active',1)->exists())$this->rules->fail('المديرية غير متاحة.');
                    if($addressId===null)$addressId=$this->saveDeliveryAddress((int)$u->id,$region,$area?(int)$area:null,$address,$d['label']??null);
                    $address['region']=DB::table('delivery_regions')->where('id',$region)->value('name');
                    $address['area']=$area?DB::table('delivery_areas')->where('id',$area)->value('name'):null;
                }else $pickup=$opts['pickup_location'];
                $requested=null;if($d['scheduleMode']==='custom'){
                    if(!$opts['custom']||empty($d['requestedDate'])||empty($d['requestedTime']))$this->rules->fail('اختيار الموعد غير متاح.');
                    $requested=Carbon::parse($d['requestedDate'].' '.$d['requestedTime'],'Asia/Aden');
                    if($requested->lte(now('Asia/Aden')))$this->rules->fail('اختاري موعدًا مستقبليًا.');
                    $days=$this->rules->setting('delivery.days',[0,1,2,3,4,5,6]);$time=$requested->format('H:i');
                    if(!in_array($requested->dayOfWeek,$days)||$time<$this->rules->setting('delivery.open','00:00')||$time>$this->rules->setting('delivery.close','23:59'))$this->rules->fail('الموعد خارج أيام أو ساعات العمل.');
                    $requested=$requested->setTimezone(config('app.timezone'))->toDateTimeString();
                }
                $quote=$this->offers->quote($u->id,$quoteRows,$fee,$d['coupon']??'',true);$total=$quote['total'];$fee-=$quote['shipping'];
                if($this->rules->minor($d['expected_total'])!==$total)$this->rules->fail('تغير الإجمالي أو رسوم التوصيل. حدّثي الصفحة قبل تأكيد الطلب.');
                $plans=$this->plans->options((int)$u->id,$delivery,$total,$fee);
                if(!isset($plans[$method]))$this->rules->fail('طريقة الدفع المختارة غير متاحة حاليًا.','payMode');
                $plan=$plans[$method];$version=$this->plans->version($plans);
                if(!empty($d['plan_version'])&&(!hash_equals($version,$d['plan_version'])||empty($d['accept_policy'])))$this->rules->fail('تغيرت سياسة الدفع أو لم يتم تأكيدها. راجعي الطلب مرة أخرى.','payMode');
                if(in_array($method,['shipping','deposit'],true)&&empty($d['plan_version']))$this->rules->fail('راجعي سياسة الدفع الجديدة أولًا.','payMode');
                $wallet=null;$ref=null;$initial=$this->rules->minor($plan['upfront']);
                if($initial>0){
                    if(!$proof&&empty($d['plan_version']))$this->rules->fail('راجعي خطة الدفع قبل إنشاء الطلب.','payMode');
                    $chosen=collect($opts['wallets'])->firstWhere('id',(int)($d['wallet']??0));
                    $lockedWallet=$chosen?DB::table('wallet_accounts')->where('id',$chosen->id)->lockForUpdate()->first():null;
                    $bank=$lockedWallet?DB::table('wallets')->where('id',$lockedWallet->wallet_id)->where('is_active',true)->first():null;
                    if(!$lockedWallet||!$lockedWallet->is_active||!$bank||!trim((string)$lockedWallet->account_number)||!trim((string)$lockedWallet->account_name))$this->rules->fail('اختاري محفظة استقبال متاحة.','wallet');
                    $wallet=(object)['id'=>$lockedWallet->id,'name'=>$bank->name,'account_name'=>$lockedWallet->account_name,'account_number'=>$lockedWallet->account_number,'instructions'=>$lockedWallet->instructions];
                    if($proof){
                        if(empty($d['transferConfirmed']))$this->rules->fail('أكدي إتمام الحوالة.');
                        $ref=trim((string)($d['transferReference']??''))?:null;
                        if($ref!==null&&DB::table('payments')->where('wallet_account_id',$wallet->id)->whereRaw('LOWER(TRIM(transfer_reference)) = ?',[mb_strtolower($ref)])->where('status_id','!=',$this->rules->id('payments','rejected'))->lockForUpdate()->first(['id']))$this->rules->fail('رقم الحوالة مستخدم مسبقًا.');
                    }
                }
                if($proof&&!$wallet)$this->rules->fail('لا يتطلب الطلب حوالة.');
                $plan+=['mode'=>$method,'wallet'=>$wallet?(array)$wallet:null,'terms'=>$this->plans->terms(),'accepted_at'=>now()->toDateTimeString(),'version'=>$version,'explicit'=>!empty($d['plan_version'])];
                $deadline=!empty($plan['hours'])?now()->addHours($plan['hours']):null;
                $oid=DB::table('orders')->insertGetId(['order_number'=>'PENDING-'.$key,'user_id'=>$u->id,'source_cart_id'=>$cart->id,'status_id'=>$this->rules->id('orders','review'),'payment_status_id'=>$this->rules->id('order_payment',$total===0?'paid':($proof?'pending_review':'unpaid')),'payment_method'=>$method==='transfer'?'transfer':'cash','payment_plan'=>json_encode($plan,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'payment_due_at'=>$deadline,'currency_code'=>'YER','display_currency'=>'YER','subtotal'=>$this->rules->amount($subtotal),'discount_total'=>$this->rules->amount($quote['discount']),'delivery_fee'=>$this->rules->amount($fee),'grand_total'=>$this->rules->amount($total),'notes'=>$d['notes']??null,'idempotency_key'=>$key,'delivery_method'=>$delivery,'customer_address_id'=>$addressId,'recipient_name'=>$contact['name'],'recipient_phone'=>$contact['phone'],'region_id'=>$region,'area_id'=>$area,'address_snapshot'=>$address?json_encode($address,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,'schedule_mode'=>$d['scheduleMode'],'requested_at'=>$requested,'pickup_location'=>$pickup,'created_at'=>now(),'updated_at'=>now()]);
                // Publish the database-generated sequential number atomically.
                DB::table('orders')->where('id',$oid)->update(['order_number'=>(string)$oid]);
                $rid=$this->offers->reserve($quote,$u->id,$oid);$this->offers->record($quote,$oid,$rid,null,$quote['shipping']);
                foreach($rows as $i=>$row){$cut=$quote['lines'][$i]??0;$row['discount_amount']=$this->rules->amount($cut);$row['line_total']=$this->rules->amount($this->rules->minor($row['line_total'])-$cut);$item=DB::table('order_items')->insertGetId($row+['order_id'=>$oid]);$this->rules->reserve($row['variant_id'],(int)$row['quantity'],$item);$this->offers->record($quote,$oid,$rid,$item,$cut);}
                if($deadline)DB::table('inventory_reservations')->whereIn('order_item_id',DB::table('order_items')->where('order_id',$oid)->select('id'))->update(['expires_at'=>$deadline]);
                $this->rules->history('order_status_history','order_id',$oid,null,$this->rules->id('orders','review'),$u->id,'تم تقديم الطلب');
                if($proof){
                    $pid=DB::table('payments')->insertGetId(['order_id'=>$oid,'attempt_number'=>1,'wallet_account_id'=>$wallet->id,'method'=>'transfer','status_id'=>$this->rules->id('payments','pending_review'),'amount'=>$this->rules->amount($initial),'claimed_amount'=>$this->rules->amount($initial),'currency_code'=>'YER','transfer_reference'=>$ref,'proof_path'=>$proof,'wallet_name_snapshot'=>$wallet->name,'account_number_snapshot'=>$wallet->account_number,'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
                    $this->rules->history('payment_status_history','payment_id',$pid,null,$this->rules->id('payments','pending_review'),$u->id);
                }
                DB::table('cart_items')->whereIn('id',$lines->pluck('id'))->delete();
                if(!DB::table('cart_items')->where('cart_id',$cart->id)->exists())DB::table('carts')->where('id',$cart->id)->update(['status_id'=>$this->rules->id('carts','converted'),'updated_at'=>now()]);
                $order=DB::table('orders')->where('id',$oid)->first();
                $this->rules->notify($order,'تم تسجيل طلبك','طلبك '.$order->order_number.' بانتظار تأكيد المتجر.');
                return [$order,true];
            },3);
            if(!$result[1]&&$proof)Storage::disk('local')->delete($proof);
            return $result[0];
        }catch(\Throwable $e){if($proof)Storage::disk('local')->delete($proof);throw $e;}
    }
}
