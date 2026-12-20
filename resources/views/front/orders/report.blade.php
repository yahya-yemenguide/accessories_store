<!doctype html>
<html lang="ar" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>ملخص الطلب {{ $order['reference'] }} | {{ $identity['name'] }}</title>
<style>
/* Independent print stylesheet: no invoice min-height or stacked print grids. */
*{box-sizing:border-box}html{font-family:Tahoma,Arial,sans-serif;color:#482a1b;background:#eee4d7;font-size:13px;line-height:1.55}body{margin:0}
.toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px max(14px,calc((100vw - 190mm)/2));background:#48271b;color:#ffecc7}
.toolbar button{font:inherit;font-weight:bold;border:1px solid #c39b60;border-radius:9px;padding:8px 18px;background:linear-gradient(140deg,#fff2c7,#dfb77a);color:#47271b;cursor:pointer}
.sheet{position:relative;isolation:isolate;width:210mm;max-width:calc(100% - 16px);margin:16px auto;padding:12mm 13mm;background:#fffefa;border:1px solid #d3b37b;box-shadow:0 12px 35px #55321a1a;overflow-wrap:anywhere}
.report-mast{display:flex;align-items:center;gap:13px;border-bottom:2px solid #c69c5e;padding:0 0 9px;margin-bottom:12px}
.report-mast img{width:62px;height:62px;object-fit:contain;flex:none}
.brand{flex:1;min-width:0}.brand h1{margin:0;font-size:23px;line-height:1.25;color:#4b2a1b}.brand p{margin:3px 0 0;font-size:11px;color:#916a36}
.report-title{text-align:left;flex:0 1 auto}.report-title h2{font-size:16px;margin:0;color:#93632e}.report-title p{font-size:10px;color:#755a41;margin:3px 0 0}
.order-strip{display:flex;flex-wrap:wrap;gap:8px 20px;align-items:center;justify-content:space-between;padding:8px 11px;border:1px solid #ddc59c;border-radius:9px;background:#fbf4e6;margin-bottom:10px;font-size:11px}
.order-strip div{min-width:0;display:flex;align-items:baseline;flex-wrap:wrap;gap:5px}.order-strip strong{font-size:12px}.label{color:#805e3c;font-size:11px;font-weight:normal}
.badge{border:1px solid #c9a36c;border-radius:12px;padding:3px 8px;color:#6a492c;font-weight:bold;background:#fffaf0;max-width:100%}
.info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-items:start;margin:10px 0}
.box{min-width:0;border:1px solid #d9bc8b;border-radius:9px;padding:9px 11px;background:#fffaf1}
.box h3,.items-title{font-size:13px;margin:0 0 6px;color:#8a5e2c;font-weight:bold}.box h3{padding-bottom:5px;border-bottom:1px solid #e2cda8}
.box dl,.financial dl{margin:0}.field{display:grid;grid-template-columns:minmax(72px,.8fr) minmax(0,1.25fr);gap:7px;padding:3px 0;align-items:baseline}
.field dt{font-size:11px;color:#805e3c}.field dd{font-weight:600;margin:0;min-width:0;text-align:left;font-size:12px;overflow-wrap:anywhere}
.ltr{direction:ltr;unicode-bidi:isolate;display:inline-block;overflow-wrap:anywhere}.wide-note{font-size:11px;color:#705335;padding:5px 0;margin:5px 0}
.items-title{margin-top:12px}.items{width:100%;border-collapse:collapse;table-layout:fixed;font-size:12px}
.items th{padding:7px 5px;background:#efe2c9;color:#553321;font-weight:bold;font-size:11px;border-block:1px solid #c8a46f}
.items td{padding:7px 5px;border-bottom:1px solid #e3d2b8;text-align:center;vertical-align:middle}
.items th:first-child,.items td:first-child{text-align:right;width:44%}.items th:nth-child(2){width:11%}.items th:last-child{width:24%}.items small{display:block;color:#876b49;font-size:10px}
.items tr{break-inside:avoid;page-break-inside:avoid}.items thead{display:table-header-group}
.financial{width:100%;max-width:88mm;margin:10px 0 0 auto;padding:9px 11px;border:1px solid #d8ba85;border-radius:9px;background:#fffaf0}
.total{display:flex;justify-content:space-between;align-items:baseline;gap:8px;flex-wrap:wrap;margin-top:6px;padding:7px 9px;border:1px solid #bd914d;border-radius:7px;background:linear-gradient(125deg,#f9eaca,#e1bb7b);font-weight:bold}
.total strong{font-size:18px;color:#4d2b1a}.footer{margin-top:12px;padding-top:6px;text-align:center;border-top:1px solid #d0ae74;color:#896339;font-size:10px}
.watermark{position:absolute;inset:0;margin:auto;width:38%;height:auto;max-height:45%;object-fit:contain;opacity:.035;z-index:-1;pointer-events:none}
.return-summary{margin:9px 0 0}.return-summary .field{grid-template-columns:minmax(0,1.2fr) minmax(0,1fr)}
@media screen and (max-width:650px){.sheet{padding:16px 12px;margin:8px auto}.report-mast{gap:9px;flex-wrap:wrap}.report-mast img{width:48px;height:48px}.brand h1{font-size:18px}.report-title{flex:1 0 100%;text-align:right}.info-grid{grid-template-columns:1fr}.items{font-size:11px}.items th{font-size:10px}.items th,.items td{padding:6px 3px}.financial{max-width:none}.toolbar button{padding:7px 10px}}
@page{size:A4 portrait;margin:11mm 12mm}
@media print{
 html,body{width:auto;height:auto;min-height:0;background:#fff;margin:0;padding:0;font-size:11pt;print-color-adjust:exact;-webkit-print-color-adjust:exact}
 .toolbar{display:none!important}.sheet{display:block;width:auto;max-width:none;min-height:0;height:auto;overflow:visible;margin:0;padding:0;border:0;box-shadow:none;background:transparent}
 .report-mast{padding-bottom:7px;margin-bottom:9px;break-inside:avoid}.report-mast img{width:52px;height:52px}.brand h1{font-size:21px}
 .order-strip{padding:6px 9px;margin-bottom:8px;break-inside:avoid}
 /* Keep the short columns side by side on paper as well as on desktop. */
 .info-grid{display:flex;gap:9px;align-items:flex-start;margin:8px 0}.info-grid>.box{flex:1 1 0;min-width:0}
 .box,.financial{padding:7px 9px}.box h3,.items-title{break-after:avoid}.field{padding:2px 0;break-inside:avoid}.field dd{font-size:11px}
 .items th,.items td{padding:6px 4px}.items-title{margin-top:10px}.items tr{break-inside:avoid}
 .financial{break-inside:avoid;page-break-inside:avoid;margin-top:8px}.total{padding:6px 9px}.footer{margin-top:8px;break-inside:avoid}
 .watermark{position:fixed;opacity:.035}
}
</style></head><body>
@php
$darDigits=app(\App\Services\Front\Customer\CustomerPreferences::class)->get((int)auth()->id())['digits'];
$digits=fn($n)=>$darDigits==='arab'?strtr((string)$n,['0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤','5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩',','=>'٬','.'=>'٫']):(string)$n;
$money=fn($v)=>$digits(number_format((float)$v, round((float)$v,2)===(float)(int)$v?0:2)).' ر.ي';
$method=$order['method']==='cash'?'الدفع عند الاستلام':'التحويل الإلكتروني';
$pickup=$order['delivery']==='pickup';
$delivery=$pickup?'الاستلام من المتجر':'التوصيل إلى العنوان';
$location=$pickup?($order['pickup']??null):($order['address']??null);
$payment=collect($order['payments'])->first(fn($p)=>!$p->return_request_id);
$refunded=collect($order['refunds'])->where('state','completed')->sum('amount');
$hasDiscount=(float)$order['discount']>0;
$recipientFields=array_filter(['الاسم'=>$order['recipient'],'الهاتف'=>$order['phone'],'طريقة الاستلام'=>$delivery,($pickup?'مكان الاستلام':'العنوان')=>$location,($order['appointment']?'الموعد المؤكد':'الموعد المطلوب')=>$order['appointment']?:$order['requested'],'ملاحظات الطلب'=>$order['notes']],fn($v)=>$v!==null&&trim((string)$v)!=='');
$paymentFields=['طريقة الدفع'=>($order['payment_plan']['label']??$method),'حالة الدفع'=>$order['payment_label']];
if($payment && $payment->wallet_name_snapshot)$paymentFields['المحفظة']=$payment->wallet_name_snapshot;
if($payment && $payment->transfer_reference)$paymentFields['مرجع الحوالة']=$payment->transfer_reference;
if($payment && $payment->rejection_reason)$paymentFields['سبب الرفض']=$payment->rejection_reason;
@endphp
<header class="toolbar"><span>معاينة التقرير</span><button type="button" onclick="window.print()">طباعة / حفظ PDF</button></header>
<main class="sheet">
<img class="watermark" src="{{ $identity['mark'] }}" alt="" aria-hidden="true">
<header class="report-mast"><img src="{{ $identity['mark'] }}" alt="شعار {{ $identity['name'] }}"><div class="brand"><h1>{{ $identity['name'] }}</h1>@if(!empty($identity['subtitle']))<p>{{ $identity['subtitle'] }}</p>@endif</div><div class="report-title"><h2>تقرير تفاصيل الطلب</h2><p>ليس فاتورة أو إثبات سداد</p></div></header>
<div class="order-strip"><div><span class="label">رقم الطلب</span><strong class="ltr">{{ $order['reference'] }}</strong></div><div><span class="label">تاريخ الطلب</span><strong class="ltr">{{ $order['created'] }}</strong></div><span class="badge">{{ $order['state_label'] }}</span></div>
@if($order['reason'])<p class="wide-note"><strong>سبب الإلغاء:</strong> {{ $order['reason'] }}</p>@endif
<div class="info-grid">
<section class="box"><h3>المستلمة والاستلام</h3><dl>
@foreach($recipientFields as $label=>$value)<div class="field"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
</dl></section>
<section class="box"><h3>الدفع</h3><dl>
@foreach($paymentFields as $label=>$value)<div class="field"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
</dl></section>
</div>
<h3 class="items-title">المنتجات</h3>
<table class="items"><thead><tr><th scope="col">المنتج</th><th scope="col">الكمية</th><th scope="col">سعر الوحدة</th>@if($hasDiscount)<th scope="col">الخصم</th>@endif<th scope="col">المجموع</th></tr></thead><tbody>
@forelse($order['items'] as $i)
<tr><td>{{ $i['name'] }}@if($i['option'])<small>{{ $i['option'] }}</small>@endif</td><td>{{ $digits($i['quantity']) }}</td><td>{{ $money($i['price']) }}</td>@if($hasDiscount)<td>{{ $money(max(0,round($i['price']*$i['quantity']-$i['total'],2))) }}</td>@endif<td>{{ $money($i['total']) }}</td></tr>
@empty<tr><td colspan="{{ $hasDiscount?5:4 }}">لا توجد تفاصيل منتجات.</td></tr>@endforelse
</tbody></table>
<section class="financial" aria-label="ملخص الحساب"><dl>
@if($hasDiscount || (float)$order['fee']>0)<div class="field"><dt>قيمة المنتجات</dt><dd>{{ $money($order['subtotal']) }}</dd></div>@endif
@if($hasDiscount)<div class="field"><dt>خصم العروض</dt><dd>{{ $money($order['discount']) }}</dd></div>@endif
@if(!$pickup || (float)$order['fee']>0)<div class="field"><dt>التوصيل</dt><dd>{{ (float)$order['fee']===0.0?'مجاني':$money($order['fee']) }}</dd></div>@endif
@if(($order['payment_plan']['paid']??0)>0)<div class="field"><dt>المدفوع المعتمد</dt><dd>{{ $money($order['payment_plan']['paid']) }}</dd></div>@endif
@if(($order['payment_plan']['remaining']??0)>0&&!in_array($order['state'],['cancelled','delivered']))<div class="field"><dt>المتبقي</dt><dd>{{ $money($order['payment_plan']['remaining']) }}</dd></div>@endif
@if(($order['payment_plan']['retained']??0)>0)<div class="field"><dt>تكلفة التوصيل المحتجزة</dt><dd>{{ $money($order['payment_plan']['retained']) }}</dd></div>@endif
@if($refunded>0)<div class="field"><dt>المبلغ المسترد</dt><dd>{{ $money($refunded) }}</dd></div>@endif
</dl><div class="total"><span>{{ $refunded>0?'إجمالي الطلب الأصلي':'إجمالي الطلب' }}</span><strong>{{ $money($order['total']) }}</strong></div></section>
<footer class="footer">شكرًا لاختياركِ {{ $identity['name'] }}</footer>
</main></body></html>
