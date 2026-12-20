@extends('layouts.front')
@section('title','تأكيد الطلب | '.\App\Services\Shared\System\StoreIdentity::current()['name'])
@section('content')
<section id="dkOrderSuccess" data-orders="{{ route('front.customer.panel',['section'=>'orders']) }}" class="dkos" dir="rtl">
<nav class="os-crumb"><a href="{{ route('front.products') }}">المجموعات الملكية</a><i class="bi bi-chevron-left"></i><span>تأكيد الطلب</span></nav>
<article class="os-card" id="osReceipt">
  <div class="os-celebration" aria-hidden="true"><div class="os-halo"></div><div class="os-orbit"></div><div class="os-orbit os-orbit-two"></div><span class="os-spark s1">✦</span><span class="os-spark s2">✧</span><span class="os-spark s3">✦</span><span class="os-spark s4">✧</span><div class="os-medal"><i class="bi bi-check-lg"></i></div><div class="os-platform"></div></div>
  <div class="os-intro"><span class="os-kicker">✦ &nbsp; {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }} &nbsp; ✦</span><h1>شكرًا لاختياركِ {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</h1><p>تم تسجيل طلبكِ بنجاح.</p></div>
  <div class="os-ticket"><div class="os-ticket-head"><div><small>الرقم المرجعي</small><strong id="osReference" dir="ltr">{{ $order['reference'] }}</strong></div><button type="button" id="osCopy" aria-label="نسخ الرقم المرجعي"><i class="bi bi-copy"></i></button></div><div class="os-facts"><div><i class="bi bi-calendar3"></i><small>التاريخ</small><strong id="osDate">{{ $order['created'] }}</strong></div><div><i class="bi bi-bag-check"></i><small>عدد القطع</small><strong id="osCount">{{ $order['items']->sum('quantity') }}</strong></div><div><i class="bi bi-wallet2"></i><small>طريقة الدفع</small><strong id="osWallet">{{ $order['payment_plan']['label']??($order['method']==='cash'?'عند الاستلام':'حوالة إلكترونية') }}</strong><small id="osPaymentStatus">{{ $order['payment_label'] }}</small></div><div><i class="bi bi-receipt"></i><small><span id="osTotalLabel">الإجمالي النهائي</span></small><strong id="osTotal" data-dar-money="{{ $order['total'] }}" data-dar-original>{{ number_format($order['total'],2).' ر.ي' }}</strong></div><div><i class="bi bi-truck"></i><small>طريقة الاستلام</small><strong id="osDelivery">{{ $order['delivery']==='pickup'?'استلام من المتجر':'توصيل' }}</strong></div><div><i class="bi bi-clock"></i><small>حالة الطلب</small><strong id="osOrderState">{{ $order['state_label'] }}</strong></div></div></div>
  <p class="os-note" id="osDeliveryNote"><i class="bi bi-info-circle"></i> {{ ($order['payment_plan']['can_submit']??false) ? 'تم حجز القطع. افتحي الطلب لإتمام الدفعة الأولى وإرسال إشعار التحويل.' : 'سيؤكد المتجر الطلب بعد استيفاء شروط الدفع والموعد.' }}</p>
  <div class="os-actions">@if($order['payment_plan']['can_submit']??false)<a class="os-primary" href="{{ route('front.customer.panel',['section'=>'orders','q'=>$order['reference'],'pay'=>$order['id']]) }}"><i class="bi bi-wallet2"></i> استكمال الدفع</a>@endif<a class="{{ ($order['payment_plan']['can_submit']??false)?'os-secondary':'os-primary' }}" href="{{ route('front.products') }}">متابعة التسوق <i class="bi bi-arrow-left"></i></a><button type="button" class="os-secondary" id="osTrack"><i class="bi bi-box-seam"></i> تتبع الطلب</button></div><p class="os-status" id="osStatus" role="status"></p>
</article>

</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
@foreach(['order-success.css' => 'orders/order-success.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
@foreach(['order-success.js' => 'orders/order-success.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
