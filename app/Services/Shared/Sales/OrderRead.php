<?php
namespace App\Services\Shared\Sales;

use Illuminate\Support\Facades\DB;
use App\Services\Shared\Catalog\CatalogData;

final class OrderRead
{
    public function __construct(private SalesRules $rules,private PaymentPlan $plans){}
    public function query(){return DB::table('orders as o')->join('statuses as s','s.id','=','o.status_id')->join('statuses as ps','ps.id','=','o.payment_status_id')->select('o.*','s.code as state','s.name as state_label','ps.code as payment_state','ps.name as payment_label');}
    public function customer(int $id,int $user): object {
        $row=$this->query()->where('o.id',$id)->where('o.user_id',$user)->first();abort_unless($row,404);return $row;
    }
    public function data(object $o,bool $admin=false): array {
        $items=DB::table('order_items')->where('order_id',$o->id)->orderBy('id')->get();
        $payments=DB::table('payments as p')->join('statuses as s','s.id','=','p.status_id')->where('p.order_id',$o->id)->orderByDesc('p.id')->get(['p.id','p.return_request_id','p.method','p.amount','p.claimed_amount','p.transfer_reference','p.wallet_name_snapshot','p.submitted_at','p.reviewed_at','p.rejection_reason','p.proof_path','s.code as state','s.name as state_label']);
        $returns=DB::table('return_requests as r')->join('order_items as i','i.id','=','r.order_item_id')->join('statuses as s','s.id','=','r.status_id')->where('i.order_id',$o->id)->orderByDesc('r.id')->get(['r.id','r.return_number','r.order_item_id','i.product_name','r.type','r.quantity','r.reason','r.admin_note','r.original_value','r.price_difference','r.replacement_name_snapshot','r.replacement_variant_id','r.restocked_quantity','r.created_at','s.code as state','s.name as state_label']);
        $refunds=DB::table('refunds as r')->join('statuses as s','s.id','=','r.status_id')->where('r.order_id',$o->id)->orderByDesc('r.id')->get(['r.id','r.amount','r.refund_number','r.reason','r.transaction_reference','r.return_request_id','r.processed_at','s.code as state','s.name as state_label']);
        $address=json_decode($o->address_snapshot??'null',true);$history=DB::table('order_status_history as h')->join('statuses as s','s.id','=','h.to_status_id')->where('h.order_id',$o->id)->orderBy('h.id')->get(['s.name as label','h.note','h.created_at']);
        $invoice=DB::table('invoices')->where('order_id',$o->id)->orderBy('id')->get(['id','invoice_number','invoice_type','grand_total','issued_at']);
        $deadline=$o->state==='delivered'?app(SalesPolicy::class)->returnDeadline($o):null;
        $plan=$this->plans->read($o);
        return ['payment_plan'=>$plan,'delivery_failure'=>$o->state==='delivery_failed'?preg_replace('/^[A-Z_]+:/','',(string)$o->delivery_notes):null,'id'=>(int)$o->id,'reference'=>$o->order_number,'state'=>$o->state,'can_return'=>$o->state==='delivered'&&(!$deadline||now()->lte($deadline)),'return_deadline'=>$deadline?->toIso8601String(),'state_label'=>$o->state_label,'payment_state'=>$o->payment_state,'payment_label'=>$o->payment_label,'method'=>$o->payment_method,'delivery'=>$o->delivery_method,'recipient'=>$o->recipient_name,'phone'=>$o->recipient_phone,'address'=>$address?implode('، ',array_filter($address,fn($v)=>is_scalar($v)&&$v!=='')):null,'pickup'=>$o->pickup_location,'requested'=>$o->requested_at,'appointment'=>$o->appointment_confirmed_at,'notes'=>$o->notes,'reason'=>$o->cancellation_reason,'created'=>$o->created_at,'subtotal'=>(float)$o->subtotal,'discount'=>(float)$o->discount_total,'fee'=>(float)$o->delivery_fee,'total'=>(float)$o->grand_total,
            'items'=>$items->map(function($i)use($returns,$admin){$row=['id'=>(int)$i->id,'variant_id'=>(int)$i->variant_id,'name'=>$i->product_name,'option'=>trim($i->color_name.' '.$i->size_name),'quantity'=>(int)$i->quantity,'price'=>(float)$i->unit_price,'total'=>(float)$i->line_total,'image'=>CatalogData::image($i->image_path_snapshot),'returnable'=>max(0,(int)$i->quantity-(int)$returns->where('order_item_id',$i->id)->where('state','!=','rejected')->sum('quantity'))];if($admin)$row['cost']=(float)$i->unit_cost;return $row;}),
            'payments'=>$payments->map(function($p){$p->has_proof=(bool)$p->proof_path;unset($p->proof_path);return $p;}),
            'returns'=>$returns,'refunds'=>$refunds,'history'=>$history,'invoices'=>$invoice];
    }
}
