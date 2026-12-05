@extends('layouts.front')
@section('title','تأكيد الطلب | دار الكردي')
@section('content')
<section id="dkOrderSuccess" data-orders="{{ route('front.customer.panel',['section'=>'orders']) }}" class="dkos" dir="rtl">
<nav class="os-crumb"><a href="{{ route('front.products') }}">المجموعات الملكية</a><i class="bi bi-chevron-left"></i><span>تأكيد الطلب</span></nav>
<article class="os-card" id="osReceipt" hidden>
  <div class="os-celebration" aria-hidden="true"><div class="os-halo"></div><div class="os-orbit"></div><div class="os-orbit os-orbit-two"></div><span class="os-spark s1">✦</span><span class="os-spark s2">✧</span><span class="os-spark s3">✦</span><span class="os-spark s4">✧</span><div class="os-medal"><i class="bi bi-check-lg"></i></div><div class="os-platform"></div></div>
  <div class="os-intro"><span class="os-kicker">✦ &nbsp; دار الكردي &nbsp; ✦</span><h1>شكرًا لاختياركِ دار الكردي</h1><p>اكتملت تجربة إتمام الطلب بنجاح.</p><span class="os-demo">محاكاة للعرض فقط — لم يُرسل طلب أو يُدفع مبلغ.</span></div>
  <div class="os-ticket"><div class="os-ticket-head"><div><small>الرقم المرجعي التجريبي</small><strong id="osReference" dir="ltr"></strong></div><button type="button" id="osCopy" aria-label="نسخ الرقم المرجعي"><i class="bi bi-copy"></i></button></div><div class="os-facts"><div><i class="bi bi-calendar3"></i><small>التاريخ</small><strong id="osDate"></strong></div><div><i class="bi bi-bag-check"></i><small>عدد القطع</small><strong id="osCount"></strong></div><div><i class="bi bi-wallet2"></i><small>طريقة الدفع</small><strong id="osWallet"></strong><small id="osPaymentStatus"></small></div><div><i class="bi bi-receipt"></i><small><span id="osTotalLabel">الإجمالي قبل التوصيل</span></small><strong id="osTotal"></strong></div><div><i class="bi bi-truck"></i><small>طريقة الاستلام</small><strong id="osDelivery"></strong></div><div><i class="bi bi-clock"></i><small>حالة الطلب</small><strong id="osOrderState"></strong></div></div></div>
  <p class="os-note" id="osDeliveryNote"><i class="bi bi-info-circle"></i> لم تُحدد رسوم أو مدة التوصيل بعد.</p>
  <div class="os-actions"><a class="os-primary" href="{{ route('front.products') }}">متابعة التسوق <i class="bi bi-arrow-left"></i></a><button type="button" class="os-secondary" id="osTrack"><i class="bi bi-box-seam"></i> تتبع الطلب</button></div><p class="os-status" id="osStatus" role="status"></p>
</article>
<article class="os-card os-empty" id="osEmpty" hidden><i class="bi bi-bag" aria-hidden="true"></i><h1>لا يوجد طلب تجريبي لعرضه</h1><p>أكملي خطوات الطلب من حقيبة التسوق أولًا.</p><a class="os-primary" href="{{ route('front.cart') }}">العودة للحقيبة</a></article>
</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
@foreach(['order-success.css' => 'orders/order-success.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
@foreach(['order-state.js' => 'customer/order-state.js','order-success.js' => 'orders/order-success.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
