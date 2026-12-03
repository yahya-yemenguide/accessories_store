@php
$products = [
1=>['أقراط فيونكة كريستال','plated',12500,0,'أقراط بتصميم فيونكة وتفاصيل كريستالية أنيقة.'],
2=>['عقد زهرة اللؤلؤ','silver',12000,15000,'عقد بتصميم زهرة ولمسات لؤلؤية رقيقة.'],
3=>['ساعة ذهبية أنيقة','watches',25600,32000,'ساعة بتفاصيل ذهبية وتصميم كلاسيكي أنيق.'],
4=>['سوار الوردة الذهبية','plated',18500,0,'سوار بتصميم وردة يكمّل الإطلالة.'],
5=>['أقراط زركون براقة','zircon',12000,16000,'أقراط بتفاصيل لامعة تناسب الإطلالات الأنيقة.'],
6=>['خاتم حجر لامع','rings',19600,28000,'خاتم بتصميم أنيق وحجر لامع يبرز تفاصيل القطعة.'],
7=>['قلادة قطرة الزركون','zircon',16500,0,'قلادة بتصميم قطرة ولمسة بريق رقيقة.'],
];
$cats=['plated'=>'المطليات','silver'=>'الفضيات','watches'=>'الساعات','zircon'=>'الزركونات','rings'=>'الخواتم'];
[$name,$cat,$price,$old,$description]=$products[$id];
$photo=asset('assets/images/front/products/featured-'.$id.'.webp');
$gallery = [['url' => $photo, 'label' => 'القطعة كاملة', 'detail' => false]];
foreach (glob(public_path('assets/images/front/products/featured-'.$id.'-*.webp')) ?: [] as $path) {
    $gallery[] = ['url' => asset('assets/images/front/products/'.basename($path)), 'label' => 'صورة '.(count($gallery)+1), 'detail' => false];
}
if ($id === 6) {
    $gallery[] = ['url' => $photo, 'label' => 'تفصيل الحجر', 'detail' => true];
}
$related=array_filter($products,fn($p,$key)=>$key!==$id,ARRAY_FILTER_USE_BOTH);
uasort($related,fn($a,$b)=>($b[1]===$cat)<=>($a[1]===$cat));
@endphp
@extends('layouts.front')
@section('title',$name.' | دار الكردي')
@section('main_class','dkd-main')
@section('content')
<section class="dkd" id="dkDetails" data-id="{{ $id }}" data-price="{{ $price }}" data-bag-url="{{ route('front.products',['mode'=>'bag']) }}">
<nav class="dkd-crumb" aria-label="مسار الصفحة"><a href="{{ url('/') }}"><i class="bi bi-house-door"></i> الرئيسية</a><i class="bi bi-chevron-left"></i><a href="{{ route('front.products',['category'=>$cat]) }}">{{ $cats[$cat] }}</a><i class="bi bi-chevron-left"></i><span>{{ $name }}</span></nav>
<div class="dkd-showcase">
<div class="dkd-gallery"><div class="dkd-stage"><div class="dkd-stage-orbit" aria-hidden="true"></div><button type="button" class="dkd-photo" data-zoom aria-label="تكبير صورة {{ $name }}"><img src="{{ $photo }}" alt="{{ $name }}" width="560" height="730"><span class="dkd-zoom"><i class="bi bi-arrows-fullscreen"></i> تكبير الصورة</span></button>@if($old)<span class="dkd-discount">خصم {{ round(100*(1-$price/$old)) }}%</span>@endif<span class="dkd-stage-star" aria-hidden="true">✦</span></div>
@if(count($gallery) > 1)
<div class="dkd-filmstrip" aria-label="صور القطعة">
@foreach($gallery as $view)
<button type="button" data-gallery-src="{{ $view['url'] }}" data-detail="{{ (int)$view['detail'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
<span><img src="{{ $view['url'] }}" alt=""></span>{{ $view['label'] }}
</button>
@endforeach
</div>
@endif
</div>
<div class="dkd-info"><div class="dkd-signature"><span></span> دار الكردي <span></span></div><h1>{{ $name }}</h1><a class="dkd-review-jump" href="#dkdReviews"><i class="bi bi-star-fill"></i> <span data-review-label>لا توجد تقييمات بعد</span></a>
<div class="dkd-price"><strong>{{ number_format($price) }} <small>ر.ي</small></strong>@if($old)<del>{{ number_format($old) }} ر.ي</del>@endif</div>
<p class="dkd-desc">{{ $description }}</p><div class="dkd-status"><i class="bi bi-gem"></i> <span data-stock>متاحة للطلب التجريبي</span></div>
@if($id === 6)
<fieldset class="dkd-sizes" data-sizes>
<legend>اختاري مقاس الخاتم</legend>
@foreach([6=>'٦',7=>'٧',8=>'٨',9=>'٩'] as $size=>$label)
<label><input type="radio" name="ringSize" value="{{ $size }}"><span>{{ $label }} @if($size === 9)<small>نفد</small>@endif</span></label>
@endforeach
</fieldset>
@endif
<div class="dkd-options"><strong>الكمية</strong><div class="dkd-qty" aria-label="الكمية"><button type="button" data-qty="-1" aria-label="تقليل الكمية">−</button><output id="dkdQty" aria-live="polite">1</output><button type="button" data-qty="1" aria-label="زيادة الكمية">+</button></div></div>
<div class="dkd-actions"><button type="button" class="dkd-primary" data-buy="add"><i class="bi bi-bag-plus"></i> إضافة للحقيبة</button><button type="button" class="dkd-icon" data-favorite aria-label="إضافة للمفضلة" aria-pressed="false"><i class="bi bi-heart"></i></button><button type="button" class="dkd-icon" data-share aria-label="مشاركة المنتج"><i class="bi bi-share"></i></button></div>
<div class="dkd-care"><details><summary><i class="bi bi-gem"></i> مواصفات القطعة <i class="bi bi-chevron-down"></i></summary><p>الفئة: {{ $cats[$cat] }}<br>
@if($id === 6)
اللون الظاهر: ذهبي<br>التصميم: حجر مركزي دائري تحيط به أحجار صغيرة<br>المقاس: يُختار لكل خاتم عند الإضافة
@else
التصميم: {{ $description }}
@endif</p></details><details><summary><i class="bi bi-truck"></i> التوصيل والاستبدال <i class="bi bi-chevron-down"></i></summary><p><a href="{{ route('front.info','shipping') }}">معلومات التوصيل</a> · <a href="{{ route('front.info','returns') }}">سياسة الاستبدال والاسترجاع</a></p></details></div></div></div>
<section class="dkd-panel yg-reviews" id="dkdReviews" data-community>
<h2>تقييمات العملاء <small data-count></small></h2><p class="yg-note">تقييمات تجريبية للعرض فقط</p>
<button type="button" class="reviews-summary-card" data-toggle aria-expanded="false"><div class="reviews-score-block"><strong data-average></strong><div class="reviews-stars" data-stars></div><span data-experiences></span></div><div class="reviews-distribution" data-bars></div><div class="reviews-summary-toggle">عرض التقييمات أو إضافة تقييم <i class="bi bi-chevron-down"></i></div></button>
<div id="smartReviewsContainer" class="smart-reviews-panel" hidden><button class="reviews-mobile-backdrop" data-close aria-label="إغلاق"></button><div class="reviews-panel-frame"><div class="reviews-mobile-header"><div><small data-mobile-count></small><h3>تقييمات العملاء</h3></div><button data-close aria-label="إغلاق">✕</button></div><div class="reviews-panel-content"><div class="reviews-scroll-area"><div class="reviews-filter-wrapper"><div class="reviews-filter-track">@foreach(['all'=>'الكل','positive'=>'إيجابية','negative'=>'سلبية',5=>'5 ★',4=>'4 ★',3=>'3 ★',2=>'2 ★',1=>'1 ★'] as $filter=>$label)<button type="button" class="review-filter-chip {{ $filter==='all'?'active':'' }}" data-filter="{{ $filter }}">{{ $label }}</button>@endforeach</div></div><div class="reviews-list"></div></div><div class="review-composer"><div class="review-composer-top"><span data-indicator>ما هو تقييمك للقطعة؟</span><div class="rating-stars" dir="ltr">@for($n=1;$n<=5;$n++)<button type="button" data-star="{{ $n }}" aria-label="{{ $n }} نجوم">☆</button>@endfor</div><button data-cancel hidden>إلغاء</button></div><div data-preview></div><div class="review-input-shell"><button type="button" class="review-emoji-button" data-emoji aria-label="إيموجي"><i class="bi bi-emoji-smile"></i></button><input type="text" class="review-text-input" placeholder="اكتب تقييمك هنا..." maxlength="1000"><button type="button" data-photo aria-label="إرفاق صورة"><i class="bi bi-image"></i></button><input type="file" accept="image/jpeg,image/png,image/webp" hidden data-file><button type="button" class="review-publish-button" data-publish>نشر <i class="bi bi-send-fill"></i></button></div><div class="review-emoji-menu" hidden><emoji-picker></emoji-picker><div data-fallback></div></div><small data-error role="alert"></small></div></div></div></div></section>
<section class="dkd-panel dkd-questions" aria-labelledby="dkQuestionsTitle">
<div><h2 id="dkQuestionsTitle">اسألي عن القطعة</h2>
<details open><summary>{{ $id === 6 ? 'كيف أختار مقاسي؟' : 'أين أجد تفاصيل التوصيل؟' }}</summary>
<p><strong>دار الكردي</strong> {{ $id === 6 ? 'اختاري رقم مقاسكِ قبل إضافة الخاتم للحقيبة. يمكنكِ إضافة مقاسين مختلفين كلٌّ على حدة.' : 'ستجدين رابط معلومات التوصيل ضمن تفاصيل القطعة أعلاه.' }}</p></details></div>
<form data-question-form><label for="dkQuestion">سؤالكِ عن {{ $name }}</label>
<textarea id="dkQuestion" rows="2" maxlength="400" required></textarea>
<button type="submit" class="dkd-primary">إضافة السؤال <i class="bi bi-chat-dots"></i></button>
<small>معاينة خاصة بكِ في هذا المتصفح</small></form>
<div data-questions></div><small role="status" data-question-status></small>
</section>
<section class="dkd-related dk-products"><div class="dkd-related-head"><div><span>✦ مختارات دار الكردي</span><h2>قطع قد تعجبكِ</h2></div><a href="{{ route('front.products') }}">عرض الكل <i class="bi bi-arrow-left"></i></a></div><div class="dkd-rail" tabindex="0" aria-label="منتجات مقترحة قابلة للسحب">@foreach($related as $rid=>[$rname,$rcat,$rprice,$rold,$rdesc])<article class="dk-product"><div class="dk-product__media"><a class="dkc-home-image" href="{{ route('front.product.details',$rid) }}"><img loading="lazy" src="{{ asset('assets/images/front/products/featured-'.$rid.'.webp') }}" alt="{{ $rname }}"></a><a class="dkc-detail-link" href="{{ route('front.product.details',$rid) }}">عرض التفاصيل <i class="bi bi-arrow-left"></i></a></div><div class="dk-product__info"><h3><a href="{{ route('front.product.details',$rid) }}">{{ $rname }}</a></h3><div class="dk-product__bottom"><span class="dk-product__price">{{ number_format($rprice) }} <small>ر.ي</small></span><a class="dk-product__cart dkd-related-cart" href="{{ route('front.product.details',$rid) }}" aria-label="اختيار {{ $rname }}"><i class="bi bi-arrow-left"></i></a></div></div></article>@endforeach</div><p class="dkd-swipe">✦ اسحبي لاستكشاف المزيد ✦</p></section>

<dialog class="dkd-lightbox" id="dkdLightbox" aria-label="صورة المنتج المكبرة"><form method="dialog"><button aria-label="إغلاق" class="dkd-icon">×</button></form><div class="dkd-zoom-frame"><img src="{{ $photo }}" alt="{{ $name }}"></div></dialog><div class="dkd-toast" role="status" hidden></div>
</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
@foreach(['featured-products.css' => 'home/featured-products.css','product-details.css' => 'catalog/product-details.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
<script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@1/index.js"></script>
@foreach(['product-details.js' => 'catalog/product-details.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
