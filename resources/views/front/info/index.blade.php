@extends('layouts.front')
@php($seoSectionTitle=['about'=>'من نحن','faq'=>'الأسئلة الشائعة','privacy'=>'سياسة الخصوصية','terms'=>'الشروط والأحكام','shipping'=>'الشحن والتوصيل','returns'=>'الاستبدال والاسترجاع'][$section] ?? 'معلومات المتجر')
@section('title',$seoSectionTitle.' | '.app(\App\Services\Shared\System\StoreIdentity::class)->data()['name'])
@section('meta_description',\Illuminate\Support\Str::limit(trim(strip_tags((string)(collect($pageRows??[])->first()['text'] ?? ''))) ?: $seoSectionTitle .' — '.\App\Services\Shared\System\StoreIdentity::current()['name'],160,''))
@section('canonical',route('front.info',['section'=>$section]))
@section('content')
<?php
    $infoIdentity=app(\App\Services\Shared\System\StoreIdentity::class)->data();
    $sections = ['about'=>['gem','من نحن'],'faq'=>['question-circle','الأسئلة الشائعة'],'privacy'=>['shield-check','سياسة الخصوصية'],'terms'=>['file-earmark-text','الشروط والأحكام'],'shipping'=>['truck','الشحن والتوصيل'],'returns'=>['arrow-repeat','الاستبدال والاسترجاع']];
    $rows = collect($pageRows ?? [])->filter(fn($row) => is_array($row) && trim((string)($row['title'] ?? '')) !== '' && trim((string)($row['text'] ?? '')) !== '')->values();
    $first = $rows->first();
    $icons = [
        'privacy'=>['person-lock','bag-check','credit-card','bell','shield-check','person-gear'],
        'terms'=>['person-check','gem','tag','bag-check','wallet2','arrow-repeat'],
        'shipping'=>['geo-alt','clock','cash-coin','box-seam','pin-map','headset'],
        'returns'=>['calendar-check','box2-heart','exclamation-diamond','earbuds','cash-stack','truck']
    ];
    $delivery = $deliveryChoices ?? [];
    $details = $rows->slice(1)->values();
?>
<main class="dki" dir="rtl">
<header class="dki-hero"><span class="dki-glint" aria-hidden="true"></span><i class="bi bi-gem dki-jewel dki-jewel--a" aria-hidden="true"></i><i class="bi bi-stars dki-jewel dki-jewel--b" aria-hidden="true"></i><div class="dki-mark"><img src="{{ $infoIdentity['mark'] }}" alt=""></div><h1>{{ $infoIdentity['name'] }}</h1><p>{{ \App\Services\Shared\System\StoreIdentity::current()['tagline'] }}</p><span aria-hidden="true">✧ ─── ✦ ─── ✧</span></header>
<nav class="dki-tabs" aria-label="معلومات المتجر">
@foreach($sections as $key=>$item)
<a href="{{ route('front.info',['section'=>$key]) }}" @if($section===$key) aria-current="page" @endif><i class="bi bi-{{ $item[0] }}" aria-hidden="true"></i><span>{{ $item[1] }}</span></a>
@endforeach
</nav>
<article class="dki-content" data-store-page="{{ $section }}"><header><span class="dki-medal"><i class="bi bi-{{ $sections[$section][0] }}"></i></span><h2>{{ $sections[$section][1] }}</h2></header>
@if($section==='returns')
    @php($returnDays=app(\App\Services\Shared\Sales\SalesPolicy::class)->data()['returnDays'])
    @if($returnDays>0)
      <div class="dki-policy-foot"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>المدة المحددة للطلبات المشمولة بالسياسة الحالية: {{ $returnDays }} يومًا من التسليم.</span></div>
    @endif
@endif
@switch($section)
@case('about')
    @if($first)
        <p>{{ $first['text'] }}</p>
        @if($rows->count()>1)
            <div class="dki-values">
            @foreach($rows->slice(1)->values() as $index=>$row)
                <div><i class="bi bi-{{ ['gem','heart','bag-heart'][$index % 3] }}"></i><h3>{{ $row['title'] }}</h3><p>{{ $row['text'] }}</p></div>
            @endforeach
            </div>
        @endif
    @else
        <div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>لم تُنشر نبذة المتجر بعد.</span></div>
    @endif
    <a class="dki-cta" href="{{ route('front.products') }}">استكشفي التشكيلة <i class="bi bi-arrow-left"></i></a>
    @break
@case('faq')
    @forelse($rows as $row)
        <details class="dki-question"><summary>{{ $row['title'] }}<i class="bi bi-chevron-down"></i></summary><p>{{ $row['text'] }}</p></details>
    @empty
        <div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>لا توجد أسئلة منشورة حاليًا.</span></div>
    @endforelse
    @break
@default
    @if($first)
        <section class="dki-policy-intro"><span class="dki-policy-orb"><i class="bi bi-{{ $sections[$section][0] }}" aria-hidden="true"></i></span><div><h3>{{ $first['title'] }}</h3><p>{{ $first['text'] }}</p></div></section>
    @endif
    @if($section==='shipping' && ($delivery['delivery'] ?? false))
        <div class="dki-steps" aria-label="مراحل الإجراء"><div><span class="dki-step-icon"><i class="bi bi-bag-check" aria-hidden="true"></i></span><small>01</small><strong>تأكيد الطلب</strong></div><div><span class="dki-step-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><small>02</small><strong>التجهيز</strong></div><div><span class="dki-step-icon"><i class="bi bi-truck" aria-hidden="true"></i></span><small>03</small><strong>الشحن</strong></div><div><span class="dki-step-icon"><i class="bi bi-house-check" aria-hidden="true"></i></span><small>04</small><strong>الاستلام</strong></div></div>
    @elseif($section==='returns' && $first)
        <div class="dki-steps" aria-label="مراحل الإجراء"><div><span class="dki-step-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span><small>01</small><strong>تقديم الطلب</strong></div><div><span class="dki-step-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span><small>02</small><strong>المراجعة</strong></div><div><span class="dki-step-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><small>03</small><strong>تسليم القطعة</strong></div><div><span class="dki-step-icon"><i class="bi bi-check-circle" aria-hidden="true"></i></span><small>04</small><strong>إتمام الإجراء</strong></div></div>
    @endif
    @if($rows->count()>1 || $section==='shipping')
        <div class="dki-policy-grid">
            @if($section==='shipping')
                @for($index=0;$index<max(6,$details->count());$index++)
                    <?php $row = $details->get($index); ?>
                    @if($row || in_array($index,[0,2,4],true))
                        <section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-{{ $icons[$section][$index % 6] }}" aria-hidden="true"></i></span><div>
                            <h3>{{ $row['title'] ?? ([0=>'مناطق التوصيل',2=>'رسوم التوصيل',4=>'الاستلام من المتجر'][$index] ?? '') }}</h3>
                            @if($row)<p>{{ $row['text'] }}</p>@endif
                            @if($index===0)
                                <p>{{ ($delivery['delivery'] ?? false) ? collect($delivery['regions'] ?? [])->pluck('name')->implode('، ') : 'التوصيل غير متاح حاليًا.' }}</p>
                            @elseif($index===2)
                                <p>@if(!($delivery['delivery'] ?? false)) التوصيل غير متاح حاليًا. @elseif(isset($delivery['fee'])) <span data-dar-original data-dar-money="{{ $delivery['fee'] }}">{{ number_format((float)$delivery['fee'],2) }} ر.ي</span> @else تظهر الرسوم حسب المنطقة عند إتمام الطلب. @endif</p>
                            @elseif($index===4)
                                <p>{{ ($delivery['pickup'] ?? false) ? 'الاستلام مجانًا. '.($delivery['pickup_location'] ?? '') : 'الاستلام من المتجر غير متاح حاليًا.' }}</p>
                            @endif
                        </div></section>
                    @endif
                @endfor
            @else
                @foreach($details as $index=>$row)
                    <section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-{{ $icons[$section][$index % count($icons[$section])] ?? 'gem' }}" aria-hidden="true"></i></span><div><h3>{{ $row['title'] }}</h3><p>{{ $row['text'] }}</p></div></section>
                @endforeach
            @endif
        </div>
    @endif
    @unless($first)
        <div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>لم تُنشر السياسة المعتمدة بعد.</span></div>
    @endunless
@endswitch
</article>
</main>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
<style>{!! file_get_contents(resource_path('css/front/home/footer.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/front/info/store-info.css')) !!}</style>
@endpush
@push('scripts')
<script>{!! file_get_contents(resource_path('js/front/home/footer.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/front/info/store-info.js')) !!}</script>
@endpush
