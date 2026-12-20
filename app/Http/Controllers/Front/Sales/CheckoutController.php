<?php
namespace App\Http\Controllers\Front\Sales;

use App\Http\Controllers\Controller;
use App\Services\Front\Sales\CheckoutService;
use App\Services\Shared\Sales\{OrderRead,OrderWorkflow,ReturnWorkflow,SalesRules,PaymentPlan};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};

final class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout,private OrderRead $read,private OrderWorkflow $workflow,private ReturnWorkflow $returns,private SalesRules $rules,private PaymentPlan $plans){}
    public function index(Request $r){return response()->view('front.checkout.index',['checkout'=>$this->checkout->data($r)])->header('Cache-Control','private, no-store');}
    public function quote(Request $r){$d=$r->validate(['deliveryMethod'=>'nullable|in:pickup,delivery','governorate'=>'nullable|integer','area'=>'nullable|integer','savedAddress'=>'nullable|integer','coupon'=>'nullable|string|max:30']);return response()->json($this->checkout->quote($r,$d))->header('Cache-Control','private, no-store');}
    public function recovery(Request $r){
        $d=$r->validate(['key'=>'required|uuid']);
        $order=DB::table('orders')->where('user_id',$r->user()->id)->where('idempotency_key',hash('sha256',$r->user()->id.':'.$d['key']))->first(['id']);
        return response()->json(['redirect'=>$order?route('front.order.success',['id'=>$order->id]):null])->header('Cache-Control','private, no-store');
    }
    public function submit(Request $r){
        $d=$r->validate(['key'=>'required|uuid','deliveryMethod'=>'required|in:pickup,delivery','governorate'=>'nullable|integer','area'=>'nullable|integer','savedAddress'=>'nullable|integer','city'=>'nullable|string|max:80','district'=>'nullable|string|max:80','street'=>'nullable|string|max:100','landmark'=>'nullable|string|max:100','label'=>'nullable|string|max:40','addressExtra'=>'nullable|string|max:180','scheduleMode'=>'required|in:asap,custom','requestedDate'=>'nullable|date_format:Y-m-d','requestedTime'=>'nullable|date_format:H:i','notes'=>'nullable|string|max:300','payMode'=>'required|in:cash,transfer,shipping,deposit','plan_version'=>'nullable|string|size:64','accept_policy'=>'nullable|boolean','wallet'=>'nullable|integer','transferReference'=>'nullable|string|max:80','paymentProof'=>'nullable|image|mimes:jpeg,png,webp|max:5120','transferConfirmed'=>'nullable|boolean','coupon'=>'nullable|string|max:30','expected_total'=>'required|numeric|min:0|max:999999999999.99']);
        $o=$this->checkout->submit($r,$d);return response()->json(['redirect'=>route('front.order.success',['id'=>$o->id])],201);
    }
    public function success(Request $r){if(!$r->filled('id'))return redirect()->route('front.customer.panel',['section'=>'orders']);$o=$this->read->customer((int)$r->query('id'),$r->user()->id);return response()->view('front.orders.success',['order'=>$this->read->data($o)])->header('Cache-Control','private, no-store');}
    public function orders(Request $r){
        $q=$this->read->query()->where('o.user_id',$r->user()->id);
        $filters=$r->validate(['q'=>'nullable|string|max:80','state'=>'nullable|in:review,confirmed,preparing,ready,shipping,delivery_failed,delivered,cancelled,all','sort'=>'nullable|in:new,old','page'=>'nullable|integer|min:1']);
        if(!empty($filters['q']))$q->where('o.order_number','like','%'.$filters['q'].'%');
        if(in_array($r->query('state'),['review','confirmed','preparing','ready','shipping','delivery_failed','delivered','cancelled'],true))$q->where('s.code',$r->query('state'));
        $p=$q->orderBy('o.id',$r->query('sort')==='old'?'asc':'desc')->paginate(12);
        $choices=$this->rules->choices();
        return response()->json(['items'=>$p->getCollection()->map(fn($o)=>$this->read->data($o)),'page'=>$p->currentPage(),'pages'=>$p->lastPage(),'total'=>$p->total(),'wallets'=>[]])->header('Cache-Control','private, no-store');
    }
    public function cancel(Request $r,int $id){
        $d=$r->validate(['reason'=>'required|string|max:500']);DB::transaction(function()use($r,$id,$d){$o=$this->workflow->order($id);abort_unless($o->user_id==$r->user()->id,404);$this->workflow->cancel($o,$r->user()->id,$d['reason'],true);},3);return response()->json(['ok'=>true]);
    }
    public function returnItem(Request $r,int $id){
        $d=$r->validate(['item_id'=>'required|integer','type'=>'required|in:return,exchange','quantity'=>'required|integer|min:1|max:100000','replacement'=>'nullable|required_if:type,exchange|integer','reason'=>'required|string|max:500']);
        DB::transaction(function()use($r,$id,$d){$o=$this->workflow->order($id);abort_unless($o->user_id==$r->user()->id,404);$this->returns->create($o,$d['item_id'],$r->user()->id,$d);},3);return response()->json(['ok'=>true]);
    }
    public function replacements(Request $r){
        $rows=collect($this->rules->catalog->products(true))->flatMap(fn($p)=>collect($p['variants'])->filter(fn($v)=>$v['available']>0)->map(fn($v)=>['id'=>$v['id'],'name'=>$p['name'].' — '.trim($v['color'].' '.$v['size']),'available'=>$v['available']]));return response()->json($rows->values());
    }
    public function payment(Request $r,int $id){
        $d=$r->validate(['wallet'=>'required|integer','amount'=>['nullable','regex:/^\d{1,12}(?:\.\d{1,2})?$/'],'transferReference'=>'nullable|string|max:80','paymentProof'=>'required|image|mimes:jpeg,png,webp|max:5120']);
        $proof=$r->file('paymentProof')->store('sales/proofs','local');if(!$proof)$this->rules->fail('تعذر حفظ الإثبات.');
        try{DB::transaction(function()use($r,$id,$d,$proof){
            $o=$this->workflow->order($id);abort_unless($o->user_id==$r->user()->id,404);
            if(!$this->plans->canSubmit($o))$this->rules->fail('لا توجد دفعة متاحة أو توجد حوالة قيد المراجعة.');
            $plan=$this->plans->snapshot($o);$w=collect($this->plans->walletFor($o))->firstWhere('id',(int)$d['wallet']);
            if(!$w)$this->rules->fail('المحفظة ليست حساب الاستقبال المعتمد لهذا الطلب.');
            $w=(object)$w;$locked=DB::table('wallet_accounts')->where('id',$w->id)->lockForUpdate()->first();
            if(!$locked||(!$plan&&(!$locked->is_active||!DB::table('wallets')->where('id',$locked->wallet_id)->where('is_active',true)->exists())))$this->rules->fail('المحفظة غير متاحة.');
            $cancelled=$this->rules->code($o->status_id)==='cancelled';
            $remaining=$this->plans->remaining($o);
            $amount=isset($d['amount'])?$this->rules->minor($d['amount']):$remaining;
            if($amount<=0)$this->rules->fail('أدخلي قيمة الدفعة الصحيحة التي حولتِها.','amount');
            if($cancelled&&empty($d['amount']))$this->rules->fail('أدخلي قيمة الحوالة السابقة لاستردادها.','amount');
            $ref=trim((string)($d['transferReference']??''))?:null;
            if($ref!==null&&DB::table('payments')->where('wallet_account_id',$w->id)->whereRaw('LOWER(TRIM(transfer_reference)) = ?',[mb_strtolower($ref)])->where('status_id','!=',$this->rules->id('payments','rejected'))->lockForUpdate()->first(['id']))$this->rules->fail('رقم الحوالة مستخدم مسبقًا.');
            $status=$this->rules->id('payments','pending_review');
            $pid=DB::table('payments')->insertGetId(['order_id'=>$id,'attempt_number'=>(int)DB::table('payments')->where('order_id',$id)->max('attempt_number')+1,'wallet_account_id'=>$w->id,'method'=>'transfer','status_id'=>$status,'amount'=>$this->rules->amount($amount),'claimed_amount'=>$this->rules->amount($amount),'currency_code'=>'YER','transfer_reference'=>$ref,'proof_path'=>$proof,'wallet_name_snapshot'=>$w->name,'account_number_snapshot'=>$w->account_number,'submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            $this->rules->history('payment_status_history','payment_id',$pid,null,$status,$r->user()->id);
            $this->workflow->paymentStatus($o,'pending_review');
        },3);}catch(\Throwable $e){Storage::disk('local')->delete($proof);throw $e;}
        return response()->json(['ok'=>true]);
    }
    public function orderState(Request $r,int $id){
        $o=$this->read->customer($id,(int)$r->user()->id);
        $choices=$this->rules->choices();
        return response()->json(['order'=>$this->read->data($o),'wallets'=>[]])->header('Cache-Control','private, no-store');
    }
    public function orderReport(Request $r,int $id){
        $o=$this->read->customer($id,(int)$r->user()->id);
        return response()->view('front.orders.report',['order'=>$this->read->data($o),'identity'=>\App\Services\Shared\System\StoreIdentity::current()])->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow');
    }
    public function invoice(Request $r,int $id){$i=DB::table('invoices as i')->join('orders as o','o.id','=','i.order_id')->where('i.id',$id)->where('o.user_id',$r->user()->id)->select('i.*')->first();abort_unless($i,404);return response()->view('front.orders.invoice',['invoice'=>$i])->header('Cache-Control','private, no-store');}
    public function notifications(Request $r){
        $q=DB::table('notifications')->where('notifiable_type',\App\Models\User::class)->where('notifiable_id',$r->user()->id);
        $unread=(clone $q)->whereNull('read_at')->count();
        $filter=$r->validate(['filter'=>'nullable|in:all,unread,orders,offers,newProducts,messages'])['filter']??'all';
        if($filter==='unread')$q->whereNull('read_at');elseif($filter!=='all')$q->where('data->category',$filter);
        $rows=$q->orderByDesc('created_at')->orderByDesc('id')->paginate($r->boolean('preview')?6:30);
        return response()->json(['unread'=>$unread,'page'=>$rows->currentPage(),'pages'=>$rows->lastPage(),'items'=>$rows->getCollection()->map(fn($n)=>['id'=>$n->id,'data'=>json_decode($n->data,true),'read'=>!!$n->read_at,'created'=>$n->created_at])])->header('Cache-Control','private, no-store');
    }
    public function mark(Request $r){$d=$r->validate(['id'=>'nullable|uuid','all'=>'nullable|boolean']);$q=DB::table('notifications')->where('notifiable_type',\App\Models\User::class)->where('notifiable_id',$r->user()->id)->whereNull('read_at');if(empty($d['all'])){$q->where('id',$d['id']??'');}$q->update(['read_at'=>now(),'updated_at'=>now()]);return response()->json(['ok'=>true]);}
}

