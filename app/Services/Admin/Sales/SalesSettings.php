<?php
namespace App\Services\Admin\Sales;

use App\Models\User;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SalesSettings
{
    public function __construct(private SalesRules $rules){}
    public function update(User $u,array $d):void {
        if(!empty($d['region'])){
            $name=trim($d['region']);if($name==='')$this->rules->fail('اسم المحافظة مطلوب.');
            $existing=DB::table('delivery_regions')->where('name',$name)->first();
            if($existing)DB::table('delivery_regions')->where('id',$existing->id)->update(['is_active'=>true,'updated_at'=>now()]);
            else DB::table('delivery_regions')->insert(['name'=>$name,'code'=>'region-'.Str::random(12),'delivery_fee'=>$d['fee'],'is_active'=>true,'sort_order'=>0,'created_at'=>now(),'updated_at'=>now()]);
        }
        if(!empty($d['walletName'])||!empty($d['walletRecipient'])||!empty($d['walletNumber'])){
            foreach(['walletName','walletRecipient','walletNumber'] as $k)if(!trim($d[$k]??''))$this->rules->fail('أكمل اسم المحفظة والمستفيد والرقم.');
            $wallet=DB::table('wallets')->where('name',trim($d['walletName']))->first();
            $wid=$wallet?->id??DB::table('wallets')->insertGetId(['name'=>trim($d['walletName']),'code'=>'wallet-'.Str::random(12),'is_active'=>true,'sort_order'=>0,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('wallets')->where('id',$wid)->update(['is_active'=>true,'updated_at'=>now()]);
            DB::table('wallet_accounts')->updateOrInsert(['wallet_id'=>$wid,'account_number'=>trim($d['walletNumber'])],['account_name'=>trim($d['walletRecipient']),'is_active'=>true,'sort_order'=>0,'updated_at'=>now()]);
        }
        if(!empty($d['disableRegion']))DB::table('delivery_regions')->where('id',$d['disableRegion'])->update(['is_active'=>false,'updated_at'=>now()]);
        if(!empty($d['disableWallet']))DB::table('wallet_accounts')->where('id',$d['disableWallet'])->update(['is_active'=>false,'updated_at'=>now()]);
        if($d['delivery']&&!DB::table('delivery_regions')->where('is_active',true)->exists())$this->rules->fail('أضف محافظة متاحة قبل تفعيل التوصيل.');
        if($d['pickup']&&!trim($d['pickupLocation']??''))$this->rules->fail('أدخل موقع الاستلام من المتجر.');
        if($d['transfer']&&!DB::table('wallet_accounts as a')->join('wallets as w','w.id','=','a.wallet_id')->where('a.is_active',1)->where('w.is_active',1)->exists())$this->rules->fail('أضف محفظة حقيقية قبل تفعيل التحويل.');
        $this->rules->put('delivery.flat_fee',(string)$d['fee'],$u,'رسوم التوصيل الموحدة','string');
        $this->rules->put('delivery.enabled',(bool)$d['delivery'],$u,'تفعيل التوصيل','boolean');
        $this->rules->put('pickup.enabled',(bool)$d['pickup'],$u,'تفعيل الاستلام','boolean');
        $this->rules->put('pickup.location',trim($d['pickupLocation']??''),$u,'موقع الاستلام','string');
        $this->rules->put('delivery.custom_schedule',(bool)$d['custom'],$u,'تفعيل اختيار الموعد','boolean');
        $this->rules->put('payment.cash_enabled',(bool)$d['cash'],$u,'تفعيل الدفع نقدًا','boolean');
        $this->rules->put('payment.transfer_enabled',(bool)$d['transfer'],$u,'تفعيل الدفع بالتحويل','boolean');
    }
}
