<?php
namespace App\Services\Shared\Sales;

use App\Models\User;
use App\Services\Shared\Catalog\CatalogData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

final class SalesRules
{
    public function __construct(public CatalogData $catalog){}
    public function fail(string $message,string $field='order'): never {throw ValidationException::withMessages([$field=>$message]);}
    public function id(string $group,string $code): int{return $this->catalog->status($group,$code);}
    public function code(int $id): string{return (string)DB::table('statuses')->where('id',$id)->value('code');}
    public function setting(string $key,mixed $default=null): mixed {
        $v=DB::table('store_settings')->where('setting_key',$key)->value('setting_value');
        return $v===null?$default:json_decode($v,true);
    }
    public function put(string $key,mixed $value,User $actor,string $label,string $type): void {
        DB::table('store_settings')->updateOrInsert(['setting_key'=>$key],['setting_group'=>explode('.',$key)[0],'setting_value'=>json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'value_type'=>$type,'label'=>$label,'is_public'=>true,'updated_by'=>$actor->id,'updated_at'=>now()]);
        if($key==='payment.transfer_enabled')$this->put('payment.transfer_configured',true,$actor,'تم ضبط التحويل يدويًا','boolean');
    }
    // Work in integer minor units. Only authoritative database prices and fees are used.
    public function minor(mixed $v): int {
        $s=(string)$v;if(!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',$s))$this->fail('القيمة المالية غير صالحة.');
        [$a,$b]=array_pad(explode('.',$s,2),2,'');
        return (int)$a*100+(int)str_pad($b,2,'0');
    }
    public function amount(int $v): string {return intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT);}
    public function reference(string $prefix): string{return $prefix.'-'.now()->format('ymd').'-'.strtoupper(Str::random(12));}
    /** One authoritative policy for checkout and the financial settings screen.
     * Older installations seeded transfer=false without an administrator decision.
     * An explicitly saved switch always wins; a valid active account enables the
     * legacy default only when an administrator has never configured the switch.
     */
    public function paymentModes(?bool $walletReady=null): array {
        $walletReady??=DB::table('wallet_accounts as a')->join('wallets as w','w.id','=','a.wallet_id')
            ->where('a.is_active',true)->where('w.is_active',true)->whereNotNull('a.account_name')->where('a.account_name','!=','')
            ->whereNotNull('a.account_number')->where('a.account_number','!=','')->exists();
        $row=DB::table('store_settings')->where('setting_key','payment.transfer_enabled')->first(['setting_value','updated_by']);
        $explicit=(bool)$this->setting('payment.transfer_configured',false)||($row!==null&&$row->updated_by!==null);
        $configured=$row!==null&&json_decode($row->setting_value,true)===true;
        $enabled=$explicit?$configured:($configured||$walletReady);
        return ['cash'=>(bool)$this->setting('payment.cash_enabled',false),'transferEnabled'=>$enabled,'transfer'=>$enabled&&$walletReady,'walletReady'=>$walletReady,'transferConfigured'=>$explicit];
    }
    public function choices(): array {
        $regions=DB::table('delivery_regions')->where('is_active',true)->orderBy('sort_order')->orderBy('name')->get(['id','name','delivery_fee']);
        $areas=DB::table('delivery_areas')->where('is_active',true)->whereIn('region_id',$regions->pluck('id'))->orderBy('name')->get(['id','region_id','name','delivery_fee']);
        $wallets=DB::table('wallet_accounts as a')->join('wallets as w','w.id','=','a.wallet_id')->where('a.is_active',true)->where('w.is_active',true)->whereNotNull('a.account_name')->where('a.account_name','!=','')->whereNotNull('a.account_number')->where('a.account_number','!=','')->orderBy('a.sort_order')->get(['a.id','w.name','a.account_name','a.account_number','a.instructions','w.logo']);
        foreach($wallets as $wallet)$wallet->logo_url=$wallet->logo?(str_starts_with($wallet->logo,'wallets/')?app(\App\Services\Shared\Engagement\Media::class)->url($wallet->logo):asset($wallet->logo)):null;
        $payment=$this->paymentModes($wallets->isNotEmpty());
        return ['regions'=>$regions,'areas'=>$areas,'wallets'=>$wallets,'delivery'=>(bool)$this->setting('delivery.enabled',false)&&$regions->isNotEmpty(),
            'pickup'=>(bool)$this->setting('pickup.enabled',false)&&trim((string)$this->setting('pickup.location',''))!=='',
            'pickup_location'=>(string)$this->setting('pickup.location',''),'custom'=>(bool)$this->setting('delivery.custom_schedule',false),
            'cash'=>$payment['cash'],'transfer'=>$payment['transfer'],
            'fee'=>$this->setting('delivery.flat_fee',null)];
    }
    public function fee(int $regionId,?int $areaId=null): int {
        $region=DB::table('delivery_regions')->where('id',$regionId)->where('is_active',true)->first();
        if(!$region)$this->fail('منطقة التوصيل غير متاحة.','region_id');
        $area=$areaId?DB::table('delivery_areas')->where('id',$areaId)->where('region_id',$regionId)->where('is_active',true)->first():null;
        if($areaId&&!$area)$this->fail('المنطقة غير متاحة.','area');
        return $this->minor($this->setting('delivery.flat_fee',null)??$area?->delivery_fee??$region->delivery_fee);
    }
    public function history(string $table,string $foreign,int $id,?int $from,int $to,?int $actor,?string $note=null):void {
        DB::table($table)->insert([$foreign=>$id,'from_status_id'=>$from,'to_status_id'=>$to,'changed_by'=>$actor,'note'=>$note,'created_at'=>now()]);
    }
    public function notify(object $order,string $title,string $body):void {
        DB::table('notifications')->insert(['id'=>(string)Str::uuid(),'type'=>'order','notifiable_type'=>User::class,'notifiable_id'=>$order->user_id,'data'=>json_encode(['title'=>$title,'body'=>$body,'order_id'=>$order->id,'order_number'=>$order->order_number,'category'=>'orders'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
    }
    public function audit(Request $r,User $actor,string $action,string $type,int $id,string $description,array $new=[]):void {
        DB::table('audit_logs')->insert(['actor_id'=>$actor->id,'action_code'=>'admin.sales.'.$action,'entity_type'=>$type,'entity_id'=>$id,'description'=>$description,'result'=>'success','new_values'=>json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'ip_address'=>$r->ip(),'user_agent'=>mb_substr((string)$r->userAgent(),0,500),'created_at'=>now()]);
    }
    public function reserve(int $variant,int $qty,?int $item,?int $return=null): void {
        $v=DB::table('product_variants')->where('id',$variant)->lockForUpdate()->first();
        if(!$v||!$v->is_active||$v->deleted_at||$qty<1||$qty>(int)$v->stock_quantity-DB::table('inventory_reservations')->where('variant_id',$variant)->where('status_id',$this->id('inventory_reservations','reserved'))->lockForUpdate()->get()->sum('quantity'))$this->fail('الكمية المطلوبة لم تعد متاحة. راجعي الحقيبة.');
        DB::table('inventory_reservations')->insert(['variant_id'=>$variant,'order_item_id'=>$item,'return_request_id'=>$return,'quantity'=>$qty,'status_id'=>$this->id('inventory_reservations','reserved'),'reserved_at'=>now(),'expires_at'=>null,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function settleReservation(object $res,bool $consume,?int $actor,string $reason):void {
        $v=DB::table('product_variants')->where('id',$res->variant_id)->lockForUpdate()->first();
        $current=DB::table('inventory_reservations')->where('id',$res->id)->lockForUpdate()->first();
        if(!$current||$current->status_id!=$this->id('inventory_reservations','reserved'))$this->fail('حجز المخزون لم يعد نشطًا.');
        if($consume){
            if((int)$v->stock_quantity<(int)$current->quantity)$this->fail('المخزون الفعلي لا يكفي لإتمام العملية.');
            $this->movement($v,-(int)$current->quantity,$actor,$reason,$current->order_item_id,$current->return_request_id);
        }
        DB::table('inventory_reservations')->where('id',$current->id)->update(['status_id'=>$this->id('inventory_reservations',$consume?'consumed':'released'),$consume?'consumed_at':'released_at'=>now(),'release_reason'=>$reason,'updated_at'=>now()]);
    }
    public function movement(object $v,int $delta,?int $actor,string $reason,?int $item=null,?int $return=null):void{
        $before=(int)$v->stock_quantity;$after=$before+$delta;
        if($after<0)$this->fail('المخزون غير كافٍ.');
        DB::table('product_variants')->where('id',$v->id)->update(['stock_quantity'=>$after,'updated_at'=>now()]);
        DB::table('inventory_movements')->insert(['variant_id'=>$v->id,'movement_type'=>$delta<0?'sale':'return','quantity_delta'=>$delta,'quantity_before'=>$before,'quantity_after'=>$after,'unit_cost'=>$v->cost_price,'order_item_id'=>$item,'return_request_id'=>$return,'reason'=>$reason,'performed_by'=>$actor,'created_at'=>now()]);
    }
}
