@php
$name=$product['name'];$cat=$product['cat'];$price=$product['price'];$old=0;$description=$product['description'];$cats=[$cat=>$product['category']];
$photo=$product['main'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'];
$images=array_unique(array_filter(array_merge([$photo],$product['extra'],array_column($product['variants'],'image'))));
$gallery=[];foreach($images as $image)$gallery[]=['url'=>$image,'label'=>'صورة '.(count($gallery)+1),'detail'=>false];
$chosen=collect($product['variants'])->first(fn($v)=>$v['available']>0&&$v['id']===($product['display_variant']??null))??collect($product['variants'])->first(fn($v)=>$v['available']>0);
$price=$chosen['display_price']??$chosen['price']??$price;$old=$chosen['original_price']??0;
$detailIdentity=app(\App\Services\Shared\System\StoreIdentity::class)->data();
@endphp
@extends('layouts.front')
@section('title',$name.' | '.$detailIdentity['name'])
@section('meta_description',\Illuminate\Support\Str::limit(trim(strip_tags((string)$description)) ?: $name,160,''))
@section('canonical',route('front.product.details',['id'=>$id]))
@section('og_image',$photo)
@section('main_class','dkd-main')
@section('content')
<section class="dkd" id="dkDetails" data-id="{{ $id }}" data-price="{{ $price }}" data-bag-url="{{ route('front.cart') }}">
<nav class="dkd-crumb" aria-label="مسار الصفحة"><a href="{{ url('/') }}"><i class="bi bi-house-door"></i> الرئيسية</a><i class="bi bi-chevron-left"></i><a href="{{ route('front.products',['category'=>$cat]) }}">{{ $cats[$cat] }}</a><i class="bi bi-chevron-left"></i><span>{{ $name }}</span></nav>
<div class="dkd-showcase">
<div class="dkd-gallery"><div class="dkd-stage"><div class="dkd-stage-orbit" aria-hidden="true"></div><button type="button" class="dkd-photo" data-zoom aria-label="تكبير صورة {{ $name }}"><img src="{{ $photo }}" alt="{{ $name }}" width="560" height="730"><span class="dkd-zoom"><i class="bi bi-arrows-fullscreen"></i> تكبير الصورة</span></button><span class="dkd-discount" data-discount-badge @if(!$old) hidden @endif>خصم {{ $old?round(100*(1-$price/$old)):0 }}%</span><span class="dkd-stage-star" aria-hidden="true">✦</span></div>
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
<div class="dkd-info"><div class="dkd-signature"><span></span> {{ $detailIdentity['name'] }} <span></span></div><h1>{{ $name }}</h1><a class="dkd-review-jump" href="#dkdReviews"><i class="bi bi-star-fill"></i> <span data-review-label>{{ $reviewSummary['count'] ? number_format($reviewSummary['average'],1).' · '.$reviewSummary['count'].' تقييم' : 'لا توجد تقييمات بعد' }}</span></a>
<div class="dkd-price"><strong data-dar-money="{{ $price }}">{{ number_format($price,fmod($price,1)?2:0) }} <small data-dar-unit>ر.ي</small></strong><del data-dar-money="{{ $old }}" data-original-price @if(!$old) hidden @endif>{{ number_format($old) }} ر.ي</del></div>
<small data-discount-note @if(!$old) hidden @endif>سعر القطعة بعد العرض، والخصم النهائي حسب محتويات الحقيبة.</small>
<p class="dkd-desc">{{ $description }}</p><div class="dkd-status"><i class="bi bi-gem"></i> <span data-stock>{{ $chosen?'متوفرة':'نفد المخزون' }}</span></div>
<fieldset class="dkd-sizes" data-sizes>
<legend>اختاري اللون والمقاس</legend>
@forelse($product['variants'] as $v)
<label><input type="radio" name="variant" value="{{ $v['id'] }}" data-stock="{{ $v['available'] }}" data-price="{{ $v['price'] }}" data-display-price="{{ $v['display_price']??$v['price'] }}" data-original-price="{{ $v['original_price']??0 }}" data-image="{{ $v['image'] ?? $photo }}" @checked($chosen && $chosen['id']===$v['id']) @disabled(!$v['available'])><span>{{ trim($v['color'].' '.$v['size']) ?: 'القطعة' }} @if(!$v['available'])<small>نفد</small>@endif</span></label>
@empty<p>غير متوفرة حاليًا</p>@endforelse
</fieldset>
<div class="dkd-options"><strong>الكمية</strong><div class="dkd-qty" aria-label="الكمية"><button type="button" data-qty="-1" aria-label="تقليل الكمية">−</button><output id="dkdQty" aria-live="polite">1</output><button type="button" data-qty="1" aria-label="زيادة الكمية">+</button></div></div>
<div class="dkd-actions"><button type="button" class="dkd-primary" data-buy="add"><i class="bi bi-bag-plus"></i> إضافة للحقيبة</button><button type="button" class="dkd-icon" data-favorite aria-label="إضافة للمفضلة" aria-pressed="false"><i class="bi bi-heart"></i></button><button type="button" class="dkd-icon" data-share aria-label="مشاركة المنتج"><i class="bi bi-share"></i></button></div>
<div class="dkd-care"><details><summary><i class="bi bi-gem"></i> مواصفات القطعة <i class="bi bi-chevron-down"></i></summary><p>الفئة: {{ $cats[$cat] }}<br>
@if($product['material'])الخامة: {{ $product['material'] }}<br>@endif
@if($product['specs'])المواصفات: {{ $product['specs'] }}@endif</p></details><details><summary><i class="bi bi-truck"></i> التوصيل والاستبدال <i class="bi bi-chevron-down"></i></summary>@php($detailRules=app(\App\Services\Shared\Sales\SalesRules::class))
@php($detailDelivery=$detailRules->choices())
@php($detailReturnDays=app(\App\Services\Shared\Sales\SalesPolicy::class)->data()['returnDays'])
<p>@if($detailDelivery['delivery']) التوصيل متاح حسب المناطق المفعّلة. @if($detailDelivery['fee']!==null) رسوم التوصيل: <span data-dar-original data-dar-money="{{ $detailDelivery['fee'] }}">{{ number_format((float)$detailDelivery['fee'],2) }} ر.ي</span>. @endif @else التوصيل غير متاح حاليًا. @endif @if($detailDelivery['pickup']) الاستلام من المتجر مجانًا. @endif</p>
@if($detailReturnDays>0)<p>المدة الحالية للطلبات المشمولة بسياسة الاستبدال والاسترجاع: {{ $detailReturnDays }} يومًا من الاستلام.</p>@endif
@foreach(['shipping','returns'] as $policyKey)
@php($policyRows=collect($detailRules->setting('pages.'.$policyKey,[]))->filter(fn($row)=>is_array($row)&&trim((string)($row['title']??''))!==''&&trim((string)($row['text']??''))!==''))
@foreach($policyRows as $policyRow)<p><strong>{{ $policyRow['title'] }}</strong> — {{ $policyRow['text'] }}</p>@endforeach
<p><a href="{{ route('front.info',$policyKey) }}">{{ $policyKey==='shipping'?'معلومات التوصيل الكاملة':'سياسة الاستبدال والاسترجاع' }}</a></p>
@endforeach</details></div></div></div>
<section class="dkd-panel yg-reviews" id="dkdReviews" data-community data-product-id="{{ $id }}" data-login="{{ route('front.account') }}">
<h2>تقييمات العملاء <small data-count>{{ $reviewSummary['count'] }} تقييم</small></h2>
<button type="button" class="reviews-summary-card" data-toggle aria-expanded="false" aria-controls="smartReviewsContainer">
<div class="reviews-score-block"><strong data-average>{{ $reviewSummary['average']===null ? '—' : number_format($reviewSummary['average'],1) }}</strong><div class="reviews-stars" data-stars>{{ str_repeat('★',(int)round($reviewSummary['average']??0)).str_repeat('☆',5-(int)round($reviewSummary['average']??0)) }}</div><span data-experiences>{{ $reviewSummary['count'] ? 'بناءً على '.$reviewSummary['count'].' تجربة' : 'لا توجد تقييمات بعد' }}</span></div>
<div class="reviews-distribution" data-bars>@for($n=5;$n>=1;$n--)<div class="rating-progress-row"><span>{{ $n }}</span><div class="rating-progress-track"><span style="width:{{ $reviewSummary['count'] ? 100*$reviewSummary['bars'][$n]/$reviewSummary['count'] : 0 }}%"></span></div><small>{{ $reviewSummary['bars'][$n] }}</small></div>@endfor</div>
<div class="reviews-summary-toggle">عرض التقييمات أو إضافة تقييم <i class="bi bi-chevron-down"></i></div>
</button>
<div id="smartReviewsContainer" class="smart-reviews-panel" hidden aria-label="تقييمات العملاء">
<button type="button" class="reviews-mobile-backdrop" data-close aria-label="إغلاق"></button>
<div class="reviews-panel-frame">
<div class="reviews-mobile-header"><div><small data-mobile-count>{{ $reviewSummary['count'] }} تقييم</small><h3>تقييمات العملاء</h3></div><button type="button" data-close aria-label="إغلاق">✕</button></div>
<div class="reviews-panel-content">
<div class="reviews-scroll-area">
<div class="reviews-filter-wrapper"><div class="reviews-filter-track">
@foreach(['all'=>'الكل','positive'=>'إيجابية','negative'=>'سلبية',5=>'5 ★',4=>'4 ★',3=>'3 ★',2=>'2 ★',1=>'1 ★'] as $filter=>$label)
<button type="button" class="review-filter-chip {{ $filter==='all'?'active':'' }}" data-filter="{{ $filter }}" aria-pressed="{{ $filter==='all'?'true':'false' }}">{{ $label }}</button>
@endforeach
</div></div>
<div class="reviews-list" aria-live="polite"></div>
</div>
<div class="review-composer">
<div data-login-prompt hidden><span>سجّلي الدخول للمشاركة في التقييمات.</span> <a href="{{ route('front.account') }}" class="review-publish-button">تسجيل الدخول</a></div>
<div data-review-editor hidden>
<div class="review-composer-top"><span data-indicator>ما هو تقييمكِ للقطعة؟</span><div class="rating-stars" dir="ltr">@for($n=1;$n<=5;$n++)<button type="button" data-star="{{ $n }}" aria-label="{{ $n }} نجوم" aria-pressed="false">☆</button>@endfor</div><button type="button" data-cancel hidden>إلغاء</button></div>
<div data-preview></div>
<div class="review-input-shell"><button type="button" class="review-emoji-button" data-emoji aria-label="إيموجي"><i class="bi bi-emoji-smile"></i></button><input type="text" class="review-text-input" placeholder="اكتبي تقييمكِ هنا..." maxlength="1000"><button type="button" data-photo aria-label="إرفاق صورة"><i class="bi bi-image"></i></button><input type="file" accept="image/jpeg,image/png,image/webp" hidden data-file><button type="button" class="review-publish-button" data-publish>نشر <i class="bi bi-send-fill"></i></button></div>
<div class="review-emoji-menu" hidden><div data-fallback></div></div>
</div>
<small data-review-notice role="status"></small><small data-error role="alert"></small>
</div>
</div></div></div>
</section>
@if(!empty($related))
<section class="dkd-related dk-products"><div class="dkd-related-head"><div><span>✦ مختارات {{ $detailIdentity['name'] }}</span><h2>قطع قد تعجبكِ</h2></div><a href="{{ route('front.products') }}">عرض الكل <i class="bi bi-arrow-left"></i></a></div><div class="dkd-rail" tabindex="0" aria-label="منتجات مقترحة قابلة للسحب">@foreach($related as $rp)@php([$rid,$rname,$rprice]=[$rp['id'],$rp['name'],$rp['display_price']??$rp['price']])<article class="dk-product"><div class="dk-product__media"><a class="dkc-home-image" href="{{ route('front.product.details',$rid) }}"><img loading="lazy" src="{{ $rp['main'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="{{ $rname }}"></a><a class="dkc-detail-link" href="{{ route('front.product.details',$rid) }}">عرض التفاصيل <i class="bi bi-arrow-left"></i></a></div><div class="dk-product__info"><h3><a href="{{ route('front.product.details',$rid) }}">{{ $rname }}</a></h3><div class="dk-product__bottom"><span class="dk-product__price" data-dar-money="{{ $rprice }}">{{ number_format($rprice,fmod($rprice,1)?2:0) }} <small data-dar-unit>ر.ي</small>@if(!empty($rp['original_price'])) <del data-dar-money="{{ $rp['original_price'] }}" data-dar-no-unit>{{ number_format($rp['original_price']) }}</del>@endif</span><button type="button" class="dk-product__cart dkd-related-cart" data-dk-cart-product="{{ $rid }}" aria-label="إضافة {{ $rname }} للحقيبة"><i class="bi bi-bag-plus"></i></button></div></div></article>@endforeach</div><p class="dkd-swipe">✦ اسحبي لاستكشاف المزيد ✦</p></section>
@endif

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

@foreach(['product-details.js' => 'catalog/product-details.js','product-reviews.js' => 'catalog/product-reviews.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
