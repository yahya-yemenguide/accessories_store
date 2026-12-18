@extends('layouts.admin')
@section('content')
<section id="danFull" class="dan-page" dir="rtl">
  <header class="dan-head"><span class="dan-medal"><i class="bi bi-bell-fill"></i></span><h1>الإشعارات</h1><span class="dan-count" data-dan-label></span><a class="dan-back" href="{{ route('admin.preview',['section'=>'dashboard']) }}" aria-label="العودة إلى لوحة القيادة"><i class="bi bi-arrow-right"></i></a></header>
  <div class="dan-tools"><div class="dan-filters" role="group" aria-label="تصفية الإشعارات">
    @foreach(['all'=>'الكل','unread'=>'غير المقروءة','orders'=>'الطلبات','payments'=>'المالية','stock'=>'المخزون','returns'=>'المرتجعات','messages'=>'الرسائل','reviews'=>'التقييمات'] as $key=>$label)
    <button type="button" data-dan-filter="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $label }}</button>
    @endforeach
  </div><button type="button" class="dan-mark" data-dan-mark><i class="bi bi-check2-all"></i> قراءة الكل</button></div>
  <div class="dan-list" data-dan-list></div>
  <div class="dan-tools" aria-label="صفحات الإشعارات"><button type="button" class="dan-mark" data-dan-prev disabled>السابق</button><span class="dan-count" data-dan-page aria-live="polite"></span><button type="button" class="dan-mark" data-dan-next disabled>التالي</button></div>
  
</section>
@endsection
