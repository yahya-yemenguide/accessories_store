@extends('layouts.front')
@section('title','الإشعارات | '.\App\Services\Shared\System\StoreIdentity::current()['name'])
@section('content')
<main class="dkn dkn-page" data-dkn="full" dir="rtl" data-api="{{ route('front.notifications.state') }}" data-mark="{{ route('front.notifications.read') }}" data-orders="{{ route('front.customer.panel',['section'=>'orders']) }}" data-chat="{{ route('front.customer.panel',['section'=>'chat']) }}" data-offers="{{ url('/') }}#akOffers" data-products="{{ route('front.products') }}">
 <header class="dkn-head"><span class="dkn-medal"><i class="bi bi-bell"></i></span><h1>الإشعارات</h1><span class="dkn-new" data-dkn-total></span><a class="dkn-close" href="{{ url('/') }}" aria-label="العودة للرئيسية"><i class="bi bi-arrow-right"></i></a></header>
 <div class="dkn-tools"><div class="dkn-filters" aria-label="تصفية الإشعارات">
 @foreach(['all'=>'الكل','unread'=>'غير المقروءة','orders'=>'الطلبات','offers'=>'العروض','newProducts'=>'المنتجات الجديدة','messages'=>'الرسائل'] as $key=>$label)
 <button type="button" data-dkn-filter="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $label }}</button>
 @endforeach
 </div><button type="button" class="dkn-mark" data-dkn-all><i class="bi bi-check2-all"></i> قراءة الكل</button></div>
 <div class="dkn-list" data-dkn-list></div><div class="dkn-status" role="status" data-dkn-status></div>
</main>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
<style>{!! file_get_contents(resource_path('css/front/home/footer.css')) !!}</style>
@endpush
@push('scripts')
<script>{!! file_get_contents(resource_path('js/front/home/footer.js')) !!}</script>
@endpush
