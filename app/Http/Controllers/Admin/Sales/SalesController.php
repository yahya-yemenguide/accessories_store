<?php
namespace App\Http\Controllers\Admin\Sales;
use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Admin\Auth\AdminAccess;
use App\Services\Admin\Sales\SalesSettings;
use App\Services\Shared\Sales\{OrderRead,OrderWorkflow,ReturnWorkflow,SalesRules};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};

final class SalesController extends Controller{
    public function __construct(private AccountManager $accounts,private AdminAccess $access,private OrderRead $read,private OrderWorkflow $workflow,private ReturnWorkflow $returns,private SalesRules $rules,private SalesSettings $settings){}
    private function canSettings($u):bool{return !array_diff(['settings.manage','financial_settings.manage','delivery.manage'],$this->access->permissions($u));}
    public function index(Request $r){
        $d=$r->validate(['tab'=>'required|in:orders,payments,returns,reports','q'=>'nullable|string|max:100','state'=>'nullable|string|max:30','method'=>'nullable|in:cash,transfer,pickup,delivery,return,exchange','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $permissions=$this->access->permissions($r->user());$tab=$d['tab'];
        $allowed=match($tab){'orders'=>['orders.view'],'payments'=>['payments.view','refunds.view','invoices.view'],'returns'=>['returns.view'],'reports'=>['reports.view']};
        abort_unless(array_intersect($allowed,$permissions),403);
        $settings=$this->canSettings($r->user())?$this->rules->choices():null;
        if($tab==='reports'){
            $from=$d['from']??now('Asia/Aden')->subDays(29)->toDateString();$to=$d['to']??now('Asia/Aden')->toDateString();abort_if($from>$to,422,'الفترة غير صحيحة.');
            $report=app(\App\Services\Admin\Sales\SalesReports::class)->data($from,$to);
            return response()->json(['permissions'=>$permissions,'settings'=>$settings,'report'=>$report])->header('Cache-Control','private, no-store');
        }
        $q=$this->read->query();if($tab==='payments'&&!in_array('payments.view',$permissions,true)){
            $q->where(function($sub)use($permissions){
                if(in_array('refunds.view',$permissions,true))$sub->orWhereExists(fn($x)=>$x->selectRaw('1')->from('refunds')->whereColumn('refunds.order_id','o.id'));
                if(in_array('invoices.view',$permissions,true))$sub->orWhereExists(fn($x)=>$x->selectRaw('1')->from('invoices')->whereColumn('invoices.order_id','o.id'));
            });
        }
        if($tab==='returns')$q->whereExists(fn($x)=>$x->selectRaw('1')->from('return_requests as r')->join('order_items as i','i.id','=','r.order_item_id')->whereColumn('i.order_id','o.id'));
        if(!empty($d['q']))$q->where(fn($x)=>$x->where('o.order_number','like','%'.$d['q'].'%')->orWhere('o.recipient_name','like','%'.$d['q'].'%'));
        if(!empty($d['state'])&&$tab!=='returns')$q->where($tab==='payments'?'ps.code':'s.code',$d['state']);
        if(!empty($d['method'])&&$tab!=='returns')$q->where(in_array($d['method'],['cash','transfer'])?'o.payment_method':'o.delivery_method',$d['method']);
        if($tab==='returns'){
            $q->whereExists(function($x)use($d){$x->selectRaw('1')->from('return_requests as rr')->join('order_items as ii','ii.id','=','rr.order_item_id')->join('statuses as rs','rs.id','=','rr.status_id')->whereColumn('ii.order_id','o.id');if(!empty($d['state']))$x->where('rs.code',$d['state']);if(!empty($d['method']))$x->where('rr.type',$d['method']);});
        }

        $summary=[];
        if($tab==='orders') {
            $summary['total']=(clone $q)->count();
            foreach(['review','confirmed','preparing','ready','shipping','delivery_failed','delivered','cancelled'] as $state)$summary[$state]=(clone $q)->where('s.code',$state)->count();
        }elseif($tab==='payments'&&in_array('payments.view',$permissions,true)){
            $ids=(clone $q)->select('o.id');$pays=DB::table('payments')->whereIn('order_id',clone $ids);$refund=DB::table('refunds')->whereIn('order_id',clone $ids);
            $summary=['paid'=>(float)(clone $pays)->where('status_id',$this->rules->id('payments','paid'))->sum('amount'),'pending'=>(float)(clone $pays)->where('status_id',$this->rules->id('payments','pending_review'))->sum('amount'),'cash'=>(float)(clone $pays)->where('method','cash')->where('status_id',$this->rules->id('payments','paid'))->sum('amount')];
            if(in_array('refunds.view',$permissions,true)){$summary['refund']=(float)(clone $refund)->where('status_id',$this->rules->id('refunds','completed'))->sum('amount');$summary['due']=(float)(clone $refund)->where('status_id',$this->rules->id('refunds','pending'))->sum('amount');$summary['cash_refund']=(float)(clone $refund)->where('refund_method','cash')->where('status_id',$this->rules->id('refunds','completed'))->sum('amount');}
        }elseif($tab==='returns'){
            $cases=DB::table('return_requests as rr')->join('order_items as ii','ii.id','=','rr.order_item_id')->join('statuses as rs','rs.id','=','rr.status_id')->whereIn('ii.order_id',(clone $q)->select('o.id'));
            if(!empty($d['state']))$cases->where('rs.code',$d['state']);if(!empty($d['method']))$cases->where('rr.type',$d['method']);
            $summary=['total'=>(clone $cases)->count(),'review'=>(clone $cases)->where('rs.code','review')->count(),'returns'=>(clone $cases)->where('rr.type','return')->count(),'exchanges'=>(clone $cases)->where('rr.type','exchange')->count()];
        }
        $metric=(clone $q)->count();$stats=(clone $q)->select($tab==='payments'?'ps.name as label':'s.name as label')->selectRaw('COUNT(*) as count')->groupBy($tab==='payments'?'ps.name':'s.name')->get();$p=$q->orderByDesc('o.id')->paginate(20);
        $items=$p->getCollection()->map(function($o)use($permissions,$tab){$a=$this->read->data($o,false);unset($a['payment_plan']['wallets'],$a['payment_plan']['terms']);
            if(!in_array('payments.view',$permissions,true)){$a['payments']=[];unset($a['payment_plan']['paid'],$a['payment_plan']['remaining'],$a['payment_plan']['initial_remaining']);}if(!in_array('refunds.view',$permissions,true))$a['refunds']=[];if(!in_array('returns.view',$permissions,true))$a['returns']=[];if(!in_array('invoices.view',$permissions,true))$a['invoices']=[];if(!in_array('orders.view',$permissions,true)){$a['items']=[];$a['address']=null;$a['phone']=null;$a['notes']=null;$a['history']=[];}return $a;});
        return response()->json(['items'=>$items,'total'=>$metric,'stats'=>$stats,'summary'=>$summary,'page'=>$p->currentPage(),'pages'=>$p->lastPage(),'permissions'=>$permissions,'settings'=>$settings])->header('Cache-Control','private, no-store');
    }
    public function action(Request $r,int $id){
        $d=$r->validate(['op'=>'required|in:advance,cancel,approve,reject,cash,refund,return_step,schedule,delivery_failed,delivery_retry,delivery_returned,extend_payment','extend_hours'=>'nullable|integer|min:1|max:720','actual_amount'=>['nullable','regex:/^\d{1,12}(?:\.\d{1,2})?$/'],'refused'=>'nullable|boolean','returned_confirmed'=>'nullable|boolean','delivery_cost'=>['nullable','regex:/^\d{1,12}(?:\.\d{1,2})?$/'],'related'=>'nullable|integer','note'=>'nullable|string|max:500','reference'=>'nullable|string|max:100','step'=>'nullable|in:accept,reject,receive,complete','restock'=>'nullable|integer|min:0','condition'=>'nullable|in:unchecked,good,damaged','cash_confirmed'=>'nullable|boolean','appointment'=>'nullable|date_format:Y-m-d\\TH:i']);
        $op=$d['op'];[$view,$manage]=match($op){'advance','delivery_failed','delivery_retry','extend_payment'=>['orders.view','orders.transition'],'delivery_returned'=>['orders.view','orders.cancel'],'cancel'=>['orders.view','orders.cancel'],'schedule'=>['orders.view','orders.schedule'],'approve'=>['payments.view','payments.approve'],'reject'=>['payments.view','payments.reject'],'cash'=>['payments.view','payments.cash'],'refund'=>['refunds.view','refunds.process'],'return_step'=>['returns.view','returns.transition']};
        $this->accounts->write($r,$view,$manage,function($u)use($r,$id,$d,$op){
            $o=$this->workflow->order($id);$related=(int)($d['related']??0);$note=$d['note']??'';
            switch($op){
                case 'advance':$this->workflow->advance($o,$u->id);break;
                case 'cancel':$this->workflow->cancel($o,$u->id,$note);break;
                case 'approve':case 'reject':$this->workflow->paymentReview($o,$related,$u->id,$op==='approve',$note,$d['reference']??null,$d['actual_amount']??null);break;
                case 'extend_payment':$this->workflow->extendPayment($o,$u->id,(int)($d['extend_hours']??0),$note);break;
                case 'delivery_failed':$this->workflow->deliveryFailed($o,$u->id,$note,(bool)($d['refused']??false));break;
                case 'delivery_retry':$this->workflow->retryDelivery($o,$u->id,$note);break;
                case 'delivery_returned':$this->workflow->returnedToStore($o,$u->id,$note,(bool)($d['returned_confirmed']??false),$d['delivery_cost']??null);break;
                case 'cash':$this->workflow->cash($o,$u->id);break;
                case 'refund':$this->workflow->completeRefund($o,$related,$u->id,$d['reference']??'');break;
                case 'return_step':if(!empty($d['cash_confirmed']))$this->accounts->require($u,'payments.view','payments.cash');$this->returns->step($o,$related,$u->id,$d['step']??'',$d);break;
                case 'schedule':$date=\Illuminate\Support\Carbon::parse($d['appointment']??'','Asia/Aden');if(empty($d['appointment'])||$date->isPast()||in_array($this->rules->code($o->status_id),['cancelled','delivered']))$this->rules->fail('الموعد غير صالح.');DB::table('orders')->where('id',$id)->update(['appointment_confirmed_at'=>$date->setTimezone(config('app.timezone')),'appointment_confirmed_by'=>$u->id,'updated_at'=>now()]);$this->rules->notify($o,'تم تأكيد الموعد',$o->order_number.' — '.$d['appointment']);break;
            }
            $this->rules->audit($r,$u,$op,'order',$id,'تحديث الطلب '.$o->order_number,['operation'=>$op,'related'=>$related]);
        });return response()->json(['ok'=>true]);
    }
    public function createReturn(Request $r,int $id){
        $d=$r->validate(['item_id'=>'required|integer','type'=>'required|in:return,exchange','quantity'=>'required|integer|min:1|max:100000','replacement'=>'nullable|required_if:type,exchange|integer','reason'=>'required|string|max:500']);
        $this->accounts->write($r,'returns.view','returns.transition',function($u)use($r,$id,$d){
            $this->accounts->require($u,'orders.view');$o=$this->workflow->order($id);$rid=$this->returns->create($o,$d['item_id'],$u->id,$d);$this->rules->audit($r,$u,'return_create','return_request',$rid,'تسجيل استرجاع أو استبدال للطلب '.$o->order_number);
        });return response()->json(['ok'=>true]);
    }
    public function replacements(Request $r){
        $this->accounts->require($r->user(),'returns.view','returns.transition');
        return response()->json(collect($this->rules->catalog->products(true))->flatMap(fn($p)=>collect($p['variants'])->filter(fn($v)=>$v['available']>0)->map(fn($v)=>['id'=>$v['id'],'name'=>$p['name'].' — '.trim($v['color'].' '.$v['size']),'available'=>$v['available']]))->values());
    }
    public function settings(Request $r){
        $d=$r->validate(['delivery'=>'required|boolean','pickup'=>'required|boolean','cash'=>'required|boolean','transfer'=>'required|boolean','custom'=>'required|boolean','fee'=>['required','regex:/^\d{1,10}(?:\.\d{1,2})?$/'],'pickupLocation'=>'nullable|string|max:255','region'=>'nullable|string|max:100','walletName'=>'nullable|string|max:100','walletRecipient'=>'nullable|string|max:150','walletNumber'=>'nullable|string|max:80','disableRegion'=>'nullable|integer','disableWallet'=>'nullable|integer']);
        $this->accounts->write($r,null,null,function($u)use($r,$d){abort_unless($this->canSettings($u),403);$this->settings->update($u,$d);$this->rules->audit($r,$u,'settings','settings',0,'تحديث إعدادات الدفع والتوصيل');});return response()->json(['ok'=>true]);
    }
    public function proof(Request $r,int $id){$this->accounts->require($r->user(),'payments.view');$path=DB::table('payments')->where('id',$id)->value('proof_path');abort_unless($path&&str_starts_with($path,'sales/proofs/')&&Storage::disk('local')->exists($path),404);return Storage::disk('local')->response($path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}
    public function invoice(Request $r,int $id){$this->accounts->require($r->user(),'invoices.view');$i=DB::table('invoices')->where('id',$id)->first();abort_unless($i,404);return response()->view('front.orders.invoice',['invoice'=>$i])->header('Cache-Control','private, no-store');}
}
