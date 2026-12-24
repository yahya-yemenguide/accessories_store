<?php
namespace App\Services\Shared\Sales;

use Illuminate\Support\Facades\DB;

final class PaymentPlan
{
    public const EXCESS='زيادة مبلغ التحويل';
    public function __construct(private SalesRules $rules) {}
    public function settings(): array {
        $raw=$this->rules->setting('payment.plan',[]);
        return [
            'shipping'=>(bool)($raw['shipping']??false),
            'deposit'=>(bool)($raw['deposit']??false),
            'depositType'=>($raw['depositType']??'percent')==='fixed'?'fixed':'percent',
            'depositValue'=>(string)($raw['depositValue']??'50'),
            'hours'=>max(1,min(720,(int)($raw['hours']??24))),
            'retainDelivery'=>(bool)($raw['retainDelivery']??false),
            'refusalLimit'=>max(0,min(20,(int)($raw['refusalLimit']??0))),
        ];
    }
    public function label(string $mode): string {return match($mode){
        'cash'=>'الدفع عند الاستلام','transfer'=>'الدفع الإلكتروني الكامل',
        'shipping'=>'رسوم التوصيل مقدمًا','deposit'=>'عربون مقدمًا',default=>'الدفع'
    };}
    public function restricted(int $uid,array $settings): bool {
        if(!$settings['refusalLimit'])return false;
        // Only an explicitly staff-recorded refusal followed by physical return counts.
        return DB::table('orders')->where('user_id',$uid)->where('status_id',$this->rules->id('orders','cancelled'))
            ->where('delivery_notes','like','CUSTOMER_REFUSED:%')->count()>=$settings['refusalLimit'];
    }
    public function options(int $uid,string $delivery,int $total,int $fee,?array $walletModes=null): array {
        $s=$this->settings();$m=$walletModes??$this->rules->paymentModes();
        $blocked=$delivery==='delivery'&&$this->restricted($uid,$s);
        $deposit=$s['depositType']==='fixed'?$this->rules->minor($s['depositValue']):intdiv($total*(int)max(1,min(99,(int)$s['depositValue']))+99,100);
        $deposit=min($total,$deposit);
        $cashHours=app(SalesPolicy::class)->data()['reviewHours'];$out=[];
        foreach(['cash'=>[$m['cash']&&!$blocked,0],'transfer'=>[$m['transfer'],$total],
                 'shipping'=>[$s['shipping']&&$m['walletReady']&&!$blocked&&$delivery==='delivery'&&$fee>0&&$fee<$total,$fee],
                 'deposit'=>[$s['deposit']&&$m['walletReady']&&!$blocked&&$deposit>0&&$deposit<$total,$deposit]] as $mode=>[$allowed,$amount]){
            if($allowed)$out[$mode]=['label'=>$this->label($mode),'upfront'=>$this->rules->amount($amount),'remaining'=>$this->rules->amount($total-$amount),'hours'=>$amount>0?$s['hours']:($mode==='cash'&&$cashHours>0?$cashHours:null),'retainDelivery'=>$delivery==='delivery'&&$s['retainDelivery']&&$fee>0&&$amount>0];
        }
        return $out;
    }
    public function version(array $options): string {
        return hash('sha256',json_encode([$options,$this->terms()],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    public function terms(): array {
        $terms=[];
        foreach(['terms','shipping','returns'] as $key)$terms[$key]=$this->rules->setting('pages.'.$key,[]);
        $terms['returnDays']=app(SalesPolicy::class)->data()['returnDays'];
        return $terms;
    }
    public function snapshot(object $o): ?array {return !empty($o->payment_plan)?json_decode($o->payment_plan,true,512,JSON_THROW_ON_ERROR):null;}
    public function paid(object $o): int {
        $gross=$this->rules->minor(DB::table('payments')->where('order_id',$o->id)->whereNull('return_request_id')->where('status_id',$this->rules->id('payments','paid'))->sum('amount'));
        $excess=$this->rules->minor(DB::table('refunds')->where('order_id',$o->id)->where('reason',self::EXCESS)->whereIn('status_id',[$this->rules->id('refunds','pending'),$this->rules->id('refunds','completed')])->sum('amount'));
        return max(0,$gross-$excess);
    }
    public function remaining(object $o): int {return max(0,$this->rules->minor($o->grand_total)-$this->paid($o));}
    public function upfront(object $o): int {
        $p=$this->snapshot($o);
        return $p?$this->rules->minor($p['upfront']):($o->payment_method==='transfer'?$this->rules->minor($o->grand_total):0);
    }
    public function pending(object $o): bool {return DB::table('payments')->where('order_id',$o->id)->whereNull('return_request_id')->where('status_id',$this->rules->id('payments','pending_review'))->exists();}
    public function state(object $o,bool $rejected=false): string {
        if($this->pending($o))return 'pending_review';
        if(!$this->remaining($o))return 'paid';
        if($this->paid($o)>0)return 'partial';
        return $rejected?'rejected':'unpaid';
    }
    public function canSubmit(object $o,?int $remaining=null,?bool $pending=null): bool {
        $plan=$this->snapshot($o);
        $state=$o->state??$this->rules->code($o->status_id);
        if(($pending??$this->pending($o))||$state==='delivered')return false;
        // Late receipt after expiry/cancellation is allowed only for a frozen electronic
        // destination; the reviewer refunds real funds instead of reviving the order.
        if($state==='cancelled')return $plan&&isset($plan['wallet']);
        return ($remaining??$this->remaining($o))>0&&($plan?isset($plan['wallet']):($o->payment_method==='transfer'&&in_array($this->rules->code($o->payment_status_id),['unpaid','rejected','partial'],true)));
    }
    public function walletFor(object $o): array {
        $p=$this->snapshot($o);
        if(isset($p['wallet']))return [$p['wallet']];
        $choices=$this->rules->choices();return $choices['transfer']?$choices['wallets']->map(fn($w)=>(array)$w)->all():[];
    }
    public function read(object $o): array {
        $p=$this->snapshot($o);$paid=$this->paid($o);$remaining=max(0,$this->rules->minor($o->grand_total)-$paid);$state=$o->state??$this->rules->code($o->status_id);$pending=$this->pending($o);$upfront=$this->upfront($o);
        $open=!in_array($state,['cancelled','delivered','delivery_failed'],true);
        $can=$this->canSubmit($o,$remaining,$pending);
        return ['mode'=>$p['mode']??$o->payment_method,'label'=>$this->label($p['mode']??$o->payment_method),
            'upfront'=>(float)$this->rules->amount($upfront),
            'paid'=>(float)$this->rules->amount($paid),'remaining'=>(float)$this->rules->amount($remaining),
            'initial_remaining'=>(float)$this->rules->amount(max(0,$upfront-$paid)),
            'deadline'=>$o->payment_due_at??null,'expired'=>($o->payment_due_at??null)&&now()->gte(\Illuminate\Support\Carbon::parse($o->payment_due_at))&&$paid<$upfront,'terms'=>$p['terms']??null,'can_submit'=>$can,
            'retained'=>(float)($o->delivery_cost_retained??0),'retain_delivery'=>(bool)($p['retainDelivery']??false),
            'can_extend'=>$state==='review'&&!empty($o->payment_due_at)&&!$pending&&($upfront===0||$paid<$upfront),
            'can_advance'=>$open&&!($state==='review'&&!empty($o->payment_due_at)&&now()->gte(\Illuminate\Support\Carbon::parse($o->payment_due_at))&&$paid===0)&&!$pending&&$paid>=$upfront&&($state!=='shipping'&& !($state==='ready'&&$o->delivery_method==='pickup')||$remaining===0),
            'can_cash'=>$open&&!$pending&&$o->payment_method==='cash'&&$paid>=$upfront&&$remaining>0&&in_array($state,['ready','shipping'],true),
            'wallets'=>$can?$this->walletFor($o):[],
            'wallet_unavailable'=>isset($p['wallet'])&&!DB::table('wallet_accounts as a')->join('wallets as w','w.id','=','a.wallet_id')->where('a.id',$p['wallet']['id'])->where('a.is_active',true)->where('w.is_active',true)->where('a.account_number',$p['wallet']['account_number'])->exists()];
    }
}
