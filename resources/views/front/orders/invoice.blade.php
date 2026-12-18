<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>فاتورة {{ $invoice->invoice_number }} | {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</title>
<style>{!! file_get_contents(resource_path('css/front/customer/customer-invoice.css')) !!}
/* Unified invoice settlement — scoped to the shared invoice. */
.royal-settlement{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:14px;align-items:start;margin-top:18px;break-inside:avoid}
.royal-settlement>.group{min-width:0;border:1px solid #c8a368;border-radius:10px;padding:10px 12px;background:linear-gradient(145deg,#fffdf6e8,#f4e6c9b8)}
.royal-settlement h3{font-size:14px;margin:0 0 6px;padding:0 0 7px;border-bottom:1px solid #c8a368;color:#805426}
.royal-settlement .field{grid-template-columns:minmax(0,1fr) minmax(0,auto);align-items:baseline;gap:10px;margin:0;padding:7px 0;border-bottom:1px solid #e2d1b4}
.royal-settlement .field:last-child{border-bottom:0}
.royal-settlement dt{font-size:11px;line-height:1.5;color:#795b3c}
.royal-settlement dd{font-size:12px;text-align:left;line-height:1.5;color:#492b1d;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.royal-financial .field:nth-child(2) dd{color:#386749}
.royal-total{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:linear-gradient(130deg,#fff4d5,#e8c992,#f7e8c6);border:1px solid #b58b4a;border-radius:7px;margin-top:9px;padding:9px;color:#54311c}
.royal-total span{font-size:11px;font-weight:bold}.royal-total strong{font-size:19px;line-height:1.4;white-space:nowrap;font-variant-numeric:tabular-nums}
@media screen and (max-width:650px){.royal-settlement{grid-template-columns:1fr;gap:10px}.royal-settlement>.group{padding:10px 12px}.royal-total strong{font-size:18px}}
@media print{.royal-settlement{gap:12px;margin-top:15px}.royal-settlement>.group{padding:8px 10px;print-color-adjust:exact;-webkit-print-color-adjust:exact}.royal-settlement .field{padding:5px 0}.royal-total{padding:7px}.royal-total strong{font-size:18px}}
</style></head><body>
@php
$snap=json_decode($invoice->snapshot_data??'{}',true)??[];
$invoiceTitle=['sale'=>'فاتورة بيع','credit'=>'إشعار استرداد','exchange'=>'فاتورة فرق استبدال'][$invoice->invoice_type]??'فاتورة';
$darDigits=app(\App\Services\Front\Customer\CustomerPreferences::class)->get((int)auth()->id())['digits'];
$digits=fn($n)=>$darDigits==='arab'?strtr((string)$n,['0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤','5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩',','=>'٬','.'=>'٫']):(string)$n;
$money=fn($v)=>$digits(number_format((float)$v,2)).' ر.ي';
@endphp
<header class="toolbar"><span>{{ $invoiceTitle }}</span><button type="button" onclick="window.print()">طباعة</button></header>
<main class="paper">
<svg class="ornament" viewBox="0 0 794 1123" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="ivory" x1="0%" y1="0%" x2="100%" y2="100%"><stop stop-color="#f4e4c4"/><stop offset=".23" stop-color="#fffcf6"/><stop offset=".78" stop-color="#fffdf8"/><stop offset="1" stop-color="#eed8ad"/></linearGradient><linearGradient id="gold"><stop stop-color="#91612d"/><stop offset=".5" stop-color="#e7c481"/><stop offset="1" stop-color="#ac793b"/></linearGradient><g id="corner" fill="none" stroke="url(#gold)"><path d="M12 125V12H125 M20 100V20H100" stroke-width="1.4"/><path d="M25 83Q25 25 83 25Q48 31 38 52Q31 70 47 67Q63 61 48 48Q39 40 30 48 M25 95Q46 40 95 25 M25 58Q52 58 58 25" stroke-width="1.2"/><path d="M32 32l8 8-8 8-8-8z" fill="#d2ac6a"/></g></defs><rect width="794" height="1123" fill="url(#ivory)"/><rect x="12" y="12" width="770" height="1099" fill="none" stroke="#c7a36a" stroke-width=".8"/><rect x="20" y="20" width="754" height="1083" fill="none" stroke="#e3cda7" stroke-width=".6"/><use href="#corner"/><use href="#corner" transform="translate(794 0) scale(-1 1)"/><use href="#corner" transform="translate(0 1123) scale(1 -1)"/><use href="#corner" transform="translate(794 1123) scale(-1 -1)"/></svg>
<img class="watermark" src="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="" aria-hidden="true">
<header class="mast"><img src="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="شعار {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}"><h1>{{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</h1><p>{{ \App\Services\Shared\System\StoreIdentity::current()['subtitle'] }}</p><h2>{{ $invoiceTitle }}</h2></header>
<div class="info">
<section class="group"><h3>بيانات الفاتورة</h3><dl>
@foreach(['رقم الفاتورة'=>$invoice->invoice_number,'رقم الطلب'=>$snap['order']??'—','التاريخ'=>$invoice->issued_at] as $label=>$value)
<div class="field"><dt>{{ $label }}</dt><dd><span class="number">{{ $value }}</span></dd></div>
@endforeach
</dl></section>
<section class="group"><h3>بيانات المستلمة</h3><dl>
<div class="field"><dt>الاسم</dt><dd>{{ $snap['recipient']??'—' }}</dd></div>
@if(!empty($snap['refund_reference']))<div class="field"><dt>مرجع الاسترداد</dt><dd>{{ $snap['refund_reference'] }}</dd></div>@endif
</dl></section>
</div>
@if(!empty($snap['items']))
<h3 class="products-title">المنتجات</h3><table class="products"><thead><tr><th scope="col">المنتج</th><th scope="col">الكمية</th><th scope="col">سعر الوحدة</th><th scope="col">المجموع</th></tr></thead><tbody>
@foreach($snap['items'] as $i)<tr><td>{{ $i['product_name'] }} {{ $i['color_name']??'' }} {{ $i['size_name']??'' }}</td><td>{{ $digits($i['quantity']) }}</td><td>{{ $money($i['unit_price']) }}</td><td>{{ $money($i['line_total']) }}</td></tr>@endforeach
</tbody></table>@endif
<section class="settlement royal-settlement">
<section class="group royal-financial"><h3>الملخص المالي</h3><dl>
@foreach(['قيمة المنتجات قبل الخصم'=>$invoice->subtotal,'خصم العروض'=>$invoice->discount_total,'قيمة المنتجات بعد الخصم'=>$invoice->subtotal-$invoice->discount_total,'رسوم التوصيل'=>$invoice->delivery_fee] as $label=>$value)
<div class="field"><dt>{{ $label }}</dt><dd>{{ $money($value) }}</dd></div>
@endforeach
</dl><div class="royal-total"><span>إجمالي الفاتورة</span><strong>{{ $money($invoice->grand_total) }}</strong></div></section>
<section class="group royal-payment"><h3>بيانات الفاتورة</h3><dl><div class="field"><dt>العملة</dt><dd>{{ $invoice->currency_code }}</dd></div><div class="field"><dt>النوع</dt><dd>{{ $invoiceTitle }}</dd></div></dl></section>
</section>
<footer class="footer"><strong>شكرًا لاختياركم {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</strong></footer></main></body></html>
