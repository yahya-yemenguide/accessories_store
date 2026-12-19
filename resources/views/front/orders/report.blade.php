<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>تقرير الطلب {{ $order['reference'] }} | {{ $identity['name'] }}</title>
<style>{!! file_get_contents(resource_path('css/front/customer/customer-invoice.css')) !!}
.report-notice{font-size:11px;color:#805b36;text-align:center;margin:9px 0}
.report-box{border:1px solid #c7a36a;background:#fff9eea6;border-radius:12px;padding:12px;min-width:0}
.report-box h3{border-bottom:1px solid #d6ba87;padding-bottom:7px}
.report-box .field{grid-template-columns:minmax(0,1fr) minmax(0,1.2fr);gap:8px}
.report-box .field dd{text-align:end}
.report-total{background:linear-gradient(135deg,#f8e9c6,#d9b477);border:1px solid #b58b4a;border-radius:8px;padding:9px;margin-top:8px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center}
.report-total strong{font-size:19px;color:#55301e}
.report-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:14px 0;align-items:start}
.report-stack{display:grid;gap:12px;min-width:0}
.report-table{margin:10px 0 14px}
.report-table tr{break-inside:avoid}
.report-table td{overflow-wrap:anywhere}
.report-table th:first-child,.report-table td:first-child{width:36%}
.report-table th:nth-child(2){width:10%}
.report-table td:nth-child(5),.report-table th:nth-child(5){width:20%}
@media screen and (max-width:650px){.report-grid{grid-template-columns:1fr}.report-table{font-size:10px}.report-box{padding:10px}.group+.group{border:1px solid #c7a36a;padding:10px}}
/* Long reports flow over A4 pages, with margins on EVERY printed page. */
@page{size:A4 portrait;margin:12mm 13mm}
@media print{html,body{width:auto!important;background:white!important}.paper{display:block!important;width:auto!important;min-height:0!important;padding:0!important;background:white!important;border:0!important}.ornament{display:none}body::before{content:'';position:fixed;inset:-5mm;border:1px solid #c7a36a;outline:1px solid #e5d0ad;outline-offset:2px;pointer-events:none}.watermark{position:fixed;opacity:.04}.mast{border:2px solid #c7a36a;padding:10px;border-radius:10px}.report-grid{display:block}.report-stack{display:block}.report-box{margin-bottom:10px;break-inside:auto}.report-box h3{break-after:avoid}.report-box .field{break-inside:avoid}.report-table{font-size:11px}.paper>.footer{margin-top:14px}.report-notice{break-inside:avoid}}
</style></head><body>
@php
$darDigits=app(\App\Services\Front\Customer\CustomerPreferences::class)->get((int)auth()->id())['digits'];
$digits=fn($n)=>$darDigits==='arab'?strtr((string)$n,['0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤','5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩',','=>'٬','.'=>'٫']):(string)$n;
$money=fn($v)=>$digits(number_format((float)$v,2)).' ر.ي';
$method=$order['method']==='cash'?'الدفع عند الاستلام':'التحويل الإلكتروني';
$delivery=$order['delivery']==='pickup'?'الاستلام من المتجر':'التوصيل إلى العنوان';
$payments=collect($order['payments']);
$payment=$payments->first(fn($p)=>!$p->return_request_id);
$refunded=collect($order['refunds'])->where('state','completed')->sum('amount');
@endphp
<header class="toolbar"><span>معاينة تقرير الطلب</span><button type="button" onclick="window.print()">طباعة / حفظ PDF</button></header>
<main class="paper">
<svg class="ornament" viewBox="0 0 794 1123" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="ivory" x1="0%" y1="0%" x2="100%" y2="100%"><stop stop-color="#f4e4c4"/><stop offset=".23" stop-color="#fffcf6"/><stop offset=".78" stop-color="#fffdf8"/><stop offset="1" stop-color="#eed8ad"/></linearGradient><linearGradient id="gold"><stop stop-color="#91612d"/><stop offset=".5" stop-color="#e7c481"/><stop offset="1" stop-color="#ac793b"/></linearGradient><g id="corner" fill="none" stroke="url(#gold)"><path d="M12 125V12H125 M20 100V20H100" stroke-width="1.4"/><path d="M25 83Q25 25 83 25Q48 31 38 52Q31 70 47 67Q63 61 48 48Q39 40 30 48 M25 95Q46 40 95 25 M25 58Q52 58 58 25" stroke-width="1.2"/><path d="M32 32l8 8-8 8-8-8z" fill="#d2ac6a"/></g></defs><rect width="794" height="1123" fill="url(#ivory)"/><rect x="12" y="12" width="770" height="1099" fill="none" stroke="#c7a36a" stroke-width=".8"/><rect x="20" y="20" width="754" height="1083" fill="none" stroke="#e3cda7" stroke-width=".6"/><use href="#corner"/><use href="#corner" transform="translate(794 0) scale(-1 1)"/><use href="#corner" transform="translate(0 1123) scale(1 -1)"/><use href="#corner" transform="translate(794 1123) scale(-1 -1)"/></svg>

<img class="watermark" src="{{ $identity['mark'] }}" alt="" aria-hidden="true">
<header class="mast"><img src="{{ $identity['mark'] }}" alt="شعار {{ $identity['name'] }}"><h1>{{ $identity['name'] }}</h1><p>{{ $identity['subtitle'] }}</p><h2>تقرير تفاصيل الطلب</h2></header>
<p class="report-notice">ملخص محدث للطلب • ليس فاتورة ضريبية أو إثباتًا للسداد</p>
<div class="report-grid">
<section class="group report-box"><h3>بيانات الطلب</h3><dl>
@foreach(['رقم الطلب'=>$order['reference'],'تاريخ التسجيل'=>$order['created'],'حالة الطلب'=>$order['state_label'],'تاريخ إصدار التقرير'=>now()->timezone('Asia/Aden')->format('Y-m-d H:i'),'حالة الدفع'=>$order['payment_label']] as $label=>$value)
<div class="field"><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
@endforeach
@if($order['reason'])<div class="field"><dt>سبب الإلغاء</dt><dd>{{ $order['reason'] }}</dd></div>@endif
</dl></section>
<section class="group report-box"><h3>المستلمة والتوصيل</h3><dl>
@foreach(['الاسم'=>$order['recipient'],'الهاتف'=>$order['phone'],'طريقة الاستلام'=>$delivery,'العنوان / الاستلام'=>$order['address'] ?: $order['pickup'],'الموعد المفضل'=>$order['requested'] ?: 'في أقرب وقت','الموعد المؤكد'=>$order['appointment'],'ملاحظات الطلب'=>$order['notes']] as $label=>$value)
<div class="field"><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
@endforeach
</dl></section>
</div>
<h3 class="products-title">المنتجات</h3>
<table class="products report-table"><thead><tr><th scope="col">المنتج</th><th scope="col">الكمية</th><th scope="col">سعر الوحدة</th><th scope="col">الخصم</th><th scope="col">المجموع</th></tr></thead><tbody>
@forelse($order['items'] as $i)
<tr><td>{{ $i['name'] }} @if($i['option'])<small class="muted">{{ $i['option'] }}</small>@endif</td><td>{{ $digits($i['quantity']) }}</td><td>{{ $money($i['price']) }}</td><td>{{ $money(max(0,round($i['price']*$i['quantity']-$i['total'],2))) }}</td><td>{{ $money($i['total']) }}</td></tr>
@empty<tr><td colspan="5">لا توجد تفاصيل منتجات.</td></tr>@endforelse
</tbody></table>
<div class="report-grid">
<div class="report-stack">
<section class="group report-box"><h3>ملخص الحساب</h3><dl>
@foreach(['قيمة المنتجات قبل الخصم'=>$order['subtotal'],'توفير العروض'=>$order['discount'],'قيمة المنتجات بعد الخصم'=>$order['subtotal']-$order['discount'],'رسوم التوصيل'=>$order['fee']] as $label=>$value)
<div class="field"><dt>{{ $label }}</dt><dd>{{ $money($value) }}</dd></div>
@endforeach
@if($refunded > 0)<div class="field"><dt>المسترد فعليًا</dt><dd>{{ $money($refunded) }}</dd></div>@endif
</dl><div class="report-total"><span>إجمالي الطلب الأصلي</span><strong>{{ $money($order['total']) }}</strong></div></section>
@if(count($order['invoices']))<section class="group report-box"><h3>الفواتير الرسمية المرتبطة</h3><dl>@foreach($order['invoices'] as $i)<div class="field"><dt>{{ $i->invoice_number }}</dt><dd>{{ $money($i->grand_total) }}</dd></div>@endforeach</dl></section>@endif
</div>
<div class="report-stack"><section class="group report-box"><h3>متابعة الدفع</h3><dl>
<div class="field"><dt>طريقة الدفع</dt><dd>{{ $method }}</dd></div>
<div class="field"><dt>حالة الدفع</dt><dd>{{ $order['payment_label'] }}</dd></div>
@if($payment && $payment->wallet_name_snapshot)<div class="field"><dt>المحفظة</dt><dd>{{ $payment->wallet_name_snapshot }}</dd></div>@endif
@if($payment && $payment->transfer_reference)<div class="field"><dt>مرجع الحوالة</dt><dd>{{ $payment->transfer_reference }}</dd></div>@endif
@foreach($payments as $p)<div class="field"><dt>{{ $p->state_label }}</dt><dd>{{ $money($p->amount) }}</dd></div>@if($p->rejection_reason)<div class="field"><dt>سبب الرفض</dt><dd>{{ $p->rejection_reason }}</dd></div>@endif @endforeach
</dl></section>
@if(count($order['refunds']))<section class="group report-box"><h3>الاسترداد</h3><dl>@foreach($order['refunds'] as $r)<div class="field"><dt>{{ $r->refund_number }} • {{ $r->state_label }}</dt><dd>{{ $money($r->amount) }}</dd></div>@endforeach</dl></section>@endif
</div></div>
@if(count($order['history']))<section class="group report-box"><h3>تحديثات الطلب</h3><dl>@foreach($order['history'] as $h)<div class="field"><dt>{{ $h->label }}</dt><dd>{{ $h->created_at }}</dd></div>@endforeach</dl></section>@endif
@if(count($order['returns']))<section class="group report-box"><h3>الاستبدال والاسترجاع</h3><dl>@foreach($order['returns'] as $r)<div class="field"><dt>{{ $r->return_number }} • {{ $r->product_name }} ({{ $digits($r->quantity) }})</dt><dd>{{ $r->state_label }} — {{ $r->type==='exchange'?'استبدال':'استرجاع' }}</dd></div>@endforeach</dl></section>@endif
<footer class="footer"><strong>شكرًا لاختياركِ {{ $identity['name'] }}</strong></footer>
</main></body></html>
