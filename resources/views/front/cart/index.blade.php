@extends('layouts.front')
@section('title','حقيبة التسوق | '.\App\Services\Shared\System\StoreIdentity::current()['name'])
@section('content')

<section class="dkcart" id="dkCart" data-checkout="{{ route('front.checkout') }}" dir="rtl">
<nav class="dc-crumb"><a href="{{ url('/') }}">الرئيسية</a> / حقيبة التسوق</nav>
<div class="dc-hero"><div><small>✦ اختياراتك الملكية</small><h1>حقيبة التسوق</h1><p>اختياراتكِ الأنيقة تستحق أن تكون لكِ.</p></div><div class="dc-art" aria-hidden="true"><span>✧</span><div class="dc-stage"><div class="dc-orbit"></div><div class="dc-plinth"></div><div class="dc-bag"><i class="bi bi-gem"></i><span class="dc-bag-ribbon"></span></div></div><span>✦</span></div></div>
@if($requestedAdd ?? false)
<section class="dc-add-choice" id="dcAddChoice" aria-label="إضافة قطعة للحقيبة">
@if($requestedProduct)
@php($availableOptions=collect($requestedProduct['variants'])->filter(fn($v)=>$v['available']>0)->values())
<h2>{{ $requestedProduct['name'] }}</h2>
@if($availableOptions->isNotEmpty())
<form id="dcAddForm">
<label>اختاري المواصفات<select name="variant" required>
@foreach($availableOptions as $v)
<option value="{{ $v['id'] }}">{{ trim($v['color'].' '.$v['size']) ?: 'المواصفات الأساسية' }} — {{ number_format($v['price'],2) }} ر.ي</option>
@endforeach
</select></label>
<button class="dc-checkout" type="submit">إضافة إلى الحقيبة <i class="bi bi-bag-plus"></i></button>
</form>
@else<p>هذه القطعة غير متوفرة حاليًا.</p>@endif
@else<p>القطعة المطلوبة غير متاحة حاليًا.</p>@endif
<p id="dcAddStatus" role="status"></p><a href="{{ route('front.cart') }}">إغلاق</a>
</section>
@endif
<p class="dc-note" data-dar-cart-note hidden role="status"></p><p class="dc-note" id="dcLoadStatus">جارٍ تحميل الحقيبة…</p>
<div class="dc-grid" id="dcGrid" hidden><div class="dc-items"><div class="dc-toolbar"><label><input type="checkbox" id="dcAll"> تحديد الكل <small id="dcCount"></small></label><a href="{{ route('front.products') }}">متابعة التسوق <i class="bi bi-arrow-left"></i></a></div><div id="dcRows"></div></div><aside class="dc-summary"><div class="dc-summary-head"><i class="bi bi-receipt"></i><h2>ملخص الطلب</h2></div><div class="dc-line"><span>القطع المختارة</span><b id="dcChosen"></b></div><div class="dc-line"><span>قيمة القطع</span><b id="dcSubtotal"></b></div><div class="dc-line dc-saving" id="dcSavingRow" hidden><span>توفير العروض</span><b id="dcSaving"></b></div><div class="dc-total"><span>الإجمالي قبل التوصيل</span><strong id="dcTotal"></strong></div><button type="button" class="dc-checkout" id="dcCheckout" disabled>إتمام الطلب <i class="bi bi-arrow-left"></i></button><small class="dc-delivery"><i class="bi bi-truck"></i> تُحدد رسوم التوصيل عند إتمام الطلب.</small></aside></div>
<div class="dc-empty" id="dcEmpty" hidden><div class="dc-art" aria-hidden="true"><div class="dc-bag"><i class="bi bi-gem"></i></div></div><h2>حقيبتكِ تنتظر لمساتكِ الأنيقة</h2><p>اكتشفي مجموعاتنا واختاري ما يليق بإطلالتكِ.</p><a class="dc-checkout" href="{{ route('front.products') }}">اكتشفي تشكيلتنا</a></div>
<div class="dc-toast" id="dcToast" role="status" hidden><span></span><button type="button" hidden>تراجع</button></div>
<template class="dc-product"><article class="dc-item" ><input type="checkbox" class="dc-select" aria-label="تحديد القطعة"><a class="dc-photo" href="#"><img alt=""></a><div class="dc-info"><h3><a href="#"></a></h3><div class="dc-price"></div><small class="dc-option"></small><div class="dc-actions"><div class="dc-qty"><button type="button" data-act="minus" aria-label="تقليل الكمية">−</button><output></output><button type="button" data-act="plus" aria-label="زيادة الكمية">+</button></div><button type="button" data-act="favorite" aria-label="نقل للمفضلة"><i class="bi bi-heart"></i></button><button type="button" data-act="remove" aria-label="حذف"><i class="bi bi-trash3"></i></button></div></div><div class="dc-item-end"><small>إجمالي القطعة</small><strong class="dc-item-total"></strong></div></article></template>
</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
@foreach(['cart.css' => 'cart/cart.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
@foreach(['cart.js' => 'cart/cart.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush


@push('styles')
<style>
.dc-add-choice{margin:16px 0;padding:18px;border:1px solid #d5b57e;border-radius:18px;background:var(--dk-card-bg,transparent);box-shadow:0 8px 25px #986b231a}.dc-add-choice h2{font-size:1.15rem;margin-bottom:12px}.dc-add-choice form{display:flex;align-items:end;flex-wrap:wrap;gap:12px}.dc-add-choice label{display:grid;gap:5px;flex:1 1 200px}.dc-add-choice select{width:100%;padding:10px;border:1px solid #c8a773;border-radius:10px;background:inherit;color:inherit}.dc-add-choice .dc-checkout{width:auto;min-width:170px}.dc-add-choice a{color:inherit;text-decoration:underline}
</style>
@endpush
