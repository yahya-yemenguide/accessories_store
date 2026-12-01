@extends('layouts.front')
@section('title','حقيبة التسوق | دار الكردي')
@section('content')
@php
$products=[[1,'أقراط فيونكة كريستال',12500,0],[2,'عقد زهرة اللؤلؤ',12000,15000],[3,'ساعة ذهبية أنيقة',25600,32000],[4,'سوار الوردة الذهبية',18500,0],[5,'أقراط زركون براقة',12000,16000],[6,'خاتم حجر لامع',19600,28000],[7,'قلادة قطرة الزركون',16500,0]];
@endphp
<section class="dkcart" id="dkCart" dir="rtl">
<nav class="dc-crumb"><a href="{{ url('/') }}">الرئيسية</a> / حقيبة التسوق</nav>
<div class="dc-hero"><div><small>✦ اختياراتك الملكية</small><h1>حقيبة التسوق</h1><p>اختياراتكِ الأنيقة تستحق أن تكون لكِ.</p></div><div class="dc-art" aria-hidden="true"><span>✧</span><div class="dc-stage"><div class="dc-orbit"></div><div class="dc-plinth"></div><div class="dc-bag"><i class="bi bi-gem"></i><span class="dc-bag-ribbon"></span></div></div><span>✦</span></div></div>
<p class="dc-note">نسخة تجريبية • الأسعار والطلبات غير نهائية</p>
<div class="dc-grid" id="dcGrid"><div class="dc-items"><div class="dc-toolbar"><label><input type="checkbox" id="dcAll"> تحديد الكل <small id="dcCount"></small></label><a href="{{ route('front.products') }}">متابعة التسوق <i class="bi bi-arrow-left"></i></a></div><div id="dcRows"></div></div><aside class="dc-summary"><div class="dc-summary-head"><i class="bi bi-receipt"></i><h2>ملخص الطلب</h2></div><div class="dc-line"><span>القطع المختارة</span><b id="dcChosen"></b></div><div class="dc-line"><span>السعر قبل خصومات العروض</span><b id="dcSubtotal"></b></div><div class="dc-line dc-saving" id="dcSavingRow"><span>توفير العروض</span><b id="dcSaving"></b></div><div class="dc-total"><span>الإجمالي قبل التوصيل</span><strong id="dcTotal"></strong></div><button type="button" class="dc-checkout" id="dcCheckout">إتمام الطلب <i class="bi bi-arrow-left"></i></button><small class="dc-delivery"><i class="bi bi-truck"></i> رسوم التوصيل تحدد عند إتمام الطلب</small></aside></div>
<div class="dc-empty" id="dcEmpty" hidden><div class="dc-art" aria-hidden="true"><div class="dc-bag"><i class="bi bi-gem"></i></div></div><h2>حقيبتكِ تنتظر لمساتكِ الأنيقة</h2><p>اكتشفي مجموعاتنا واختاري ما يليق بإطلالتكِ.</p><a class="dc-checkout" href="{{ route('front.products') }}">اكتشفي تشكيلتنا</a><button type="button" id="dcDemo">تجربة السلة بثلاث قطع</button></div>
<div class="dc-toast" id="dcToast" role="status" hidden><span></span><button type="button" hidden>تراجع</button></div>
@foreach($products as [$id,$name,$price,$old])
<template class="dc-product" data-id="{{ $id }}" data-price="{{ $price }}" data-old="{{ $old }}"><article class="dc-item" data-id="{{ $id }}"><input type="checkbox" class="dc-select" aria-label="تحديد {{ $name }}"><a class="dc-photo" href="{{ route('front.product.details',$id) }}"><img src="{{ asset('assets/images/front/products/featured-'.$id.'.webp') }}" alt="{{ $name }}"></a><div class="dc-info"><h3><a href="{{ route('front.product.details',$id) }}">{{ $name }}</a></h3><div class="dc-price">{{ number_format($price) }} ر.ي @if($old)<del>{{ number_format($old) }}</del>@endif</div><div class="dc-actions"><div class="dc-qty"><button type="button" data-act="minus" aria-label="تقليل الكمية">−</button><output></output><button type="button" data-act="plus" aria-label="زيادة الكمية">+</button></div><button type="button" data-act="favorite" aria-label="نقل للمفضلة"><i class="bi bi-heart"></i></button><button type="button" data-act="remove" aria-label="حذف"><i class="bi bi-trash3"></i></button></div></div><div class="dc-item-end"><small>إجمالي القطعة</small><strong class="dc-item-total"></strong></div></article></template>
@endforeach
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
