@extends('layouts.front')

@php
    $seoCategoryId = request()->query('category');
    $seoCat = collect($storeCategories ?? [])->first(
        fn ($category) => is_scalar($seoCategoryId) && (string) $category['id'] === (string) $seoCategoryId
    );
    $seoCanonical = $seoCat
        ? route('front.products', ['category' => $seoCat['id']])
        : route('front.products');
    $seoDescription = $seoCat
        ? \Illuminate\Support\Str::limit(trim(strip_tags((string) ($seoCat['description'] ?? ''))) ?: 'تسوقي '.$seoCat['name'] .' من '.\App\Services\Shared\System\StoreIdentity::current()['name'], 160, '')
        : 'استكشفي مجموعات الإكسسوارات والقطع المتاحة في '.\App\Services\Shared\System\StoreIdentity::current()['name'].'.';
    $seoTitle = 'المجموعات الملكية | '.app(\App\Services\Shared\System\StoreIdentity::class)->data()['name'];
    $categories = ['all' => 'جميع القطع'] + array_column($storeCategories, 'name', 'id');
    $categoryImages = array_column($storeCategories, 'cover', 'id');
@endphp

@section('title', $seoTitle)
@section('canonical', $seoCanonical)
@section('meta_description', $seoDescription)
@section('main_class', 'dkc-main')

@section('content')
<section id="dkCatalog" class="dkc" data-url="{{ route('front.products') }}">
<nav class="dkc-crumb" aria-label="مسار الصفحة"><a href="{{ url('/') }}">الرئيسية</a><span> / </span><span>المجموعات الملكية</span></nav>
<div class="dkc-hero"><div class="dkc-hero-copy"><span class="dkc-eyebrow">✦ {{ app(\App\Services\Shared\System\StoreIdentity::class)->data()['name'] }} · المجموعات الملكية</span><h1 id="dkcTitle">أناقة تُروى بالتفاصيل</h1><p>اختاري قطعتك من مجموعاتنا، واستكشفي التفاصيل التي تليق بإطلالتكِ.</p></div><div class="dkc-hero-art is-all" data-all-image="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" aria-hidden="true"><img id="dkcHeroImage" src="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt=""><span class="dkc-orbit"></span><span class="dkc-jewel">✧</span></div></div>
@if(!empty($storeCategories))
<div class="dkc-dock luxury-categories"><div class="dkc-section-label"><i class="bi bi-grid"></i><div><strong>اختاري مجموعتكِ</strong><small>لكل ذوق حكاية</small></div></div><div class="dkc-cats" aria-label="أقسام المتجر">@foreach($categories as $key=>$label)<button type="button" class="category-card" data-cat="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}"><span class="category-frame"><span class="frame-glow"></span>@if($key==='all')<span class="dkc-cat-all"><i class="bi bi-grid-3x3-gap"></i></span>@else<img src="{{ $categoryImages[$key] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="">@endif<span class="category-orbit"></span><span class="dak-stars" aria-hidden="true"><span class="dak-star dak-star--1">✦</span><span class="dak-star dak-star--2">✦</span><span class="dak-star dak-star--3">✦</span><span class="dak-star dak-star--4">✦</span></span></span><strong>{{ $label }}</strong></button>@endforeach</div></div>
@endif
<div class="dkc-collection" id="dkcCollection"><div class="dkc-command"><div class="dkc-command-row"><label class="dkc-search"><i class="bi bi-search"></i><span><small>ابحثي عن قطعتكِ</small><input type="search" id="dkcSearch" placeholder="اسم المنتج أو القسم..." aria-label="البحث عن منتج"></span></label><button type="button" id="dkcToggle" aria-label="الفلاتر المتقدمة" aria-expanded="false" aria-controls="dkcAdvanced"><i class="bi bi-sliders2"></i><span><strong>الفلاتر المتقدمة</strong><small>تصفية وترتيب حسب ذوقكِ</small></span><b id="dkcFilterCount" hidden>0</b><i class="bi bi-chevron-down"></i></button></div><div id="dkcAdvanced" class="dkc-advanced" inert><div class="dkc-advanced-inner"><div class="dkc-advanced-head"><div class="dkc-filter-intro"><i class="bi bi-stars"></i><span><strong>تصفية ذكية</strong><small>اجمعي الخيارات التي تناسبكِ، واتجاه السعر خيار واحد فقط</small></span></div><button type="button" id="dkcReset">مسح الفلاتر</button></div><div class="dkc-chips"><button type="button" data-mode="offers" aria-pressed="false"><i class="bi bi-tag"></i><span>عليها خصم<small>العروض الحالية</small></span></button><button type="button" data-filter="new" aria-pressed="false"><i class="bi bi-stars"></i><span>وصل حديثًا<small>جديد المجموعة</small></span></button><button type="button" data-filter="best" aria-pressed="false"><i class="bi bi-award"></i><span>الأكثر مبيعًا<small>مختارات رائجة</small></span></button><button type="button" data-sort="low" aria-pressed="false"><i class="bi bi-arrow-down"></i><span>الأقل سعرًا<small>ترتيب تصاعدي</small></span></button><button type="button" data-sort="high" aria-pressed="false"><i class="bi bi-arrow-up"></i><span>الأعلى سعرًا<small>ترتيب تنازلي</small></span></button></div></div></div></div>
<p class="dkc-count" id="dkcCount" aria-live="polite"></p><div class="dkc-grid" id="dkcGrid" tabindex="0" aria-label="المنتجات، اسحبي أفقيًا على الهاتف">
@foreach($storeProducts as $p)
@php
    [$id,$name,$cat,$price,$old,$rank]=[$p['id'],$p['name'],$p['cat'],$p['display_price']??$p['price'],$p['original_price']??0,$p['sold']];
@endphp

<article class="dkc-card dk-product" data-id="{{ $id }}" data-category="{{ $cat }}" data-name="{{ $name }}" data-price="{{ $price }}" data-old="{{ $old }}" data-rank="{{ $rank }}" data-fresh="{{ (int)$p['fresh'] }}" data-published="{{ $p['published_at']??0 }}" data-offer="{{ (int)($p['has_offer']??false) }}" data-sold="{{ $p['sold'] }}" data-category-name="{{ $categories[$cat] }}"><div class="dkc-photo dk-product__media"><a class="dkc-image" href="{{ route('front.product.details', $id) }}" aria-label="تفاصيل {{ $name }}"><img src="{{ $p['main'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="{{ $name }}" loading="lazy" width="560" height="730"></a><span class="dkc-tag dk-product__tag">{{ $p['qty']===0?'نفد':(!empty($p['has_offer'])?'عرض':($p['fresh']?'وصل حديثًا':($p['featured']?'مختارة':'متوفر'))) }}</span><button class="dkc-heart dk-product__heart" type="button" data-favorite aria-label="المفضلة: {{ $name }}" aria-pressed="false"><i class="bi bi-heart"></i></button><a class="dkc-detail-link" href="{{ route('front.product.details', $id) }}">عرض التفاصيل <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div><div class="dkc-info dk-product__info"><h3><a href="{{ route('front.product.details', $id) }}">{{ $name }}</a></h3><div class="dk-product__bottom"><div class="dk-product__price" data-dar-money="{{ $price }}">{{ number_format($price, fmod($price,1)?2:0) }} <small data-dar-unit>ر.ي</small>@if($old)<del data-dar-money="{{ $old }}" data-dar-no-unit>{{ number_format($old) }}</del>@endif</div><button class="dk-product__cart" type="button" data-add aria-label="إضافة {{ $name }} للحقيبة"><i class="bi bi-bag-plus"></i></button></div></div></article>
@endforeach
</div><div class="dkc-scroll-hint" aria-hidden="true">✦ اسحبي لاستكشاف المزيد ✦</div><div class="dkc-empty" id="dkcEmpty" hidden><i class="bi bi-gem"></i><h3>لا توجد قطع مطابقة</h3><p>جرّبي تغيير البحث أو التصفية.</p><button type="button" data-reset>عرض جميع القطع</button></div></div>
<dialog class="dkc-dialog" id="dkcDialog" aria-labelledby="dkcDialogTitle"><form method="dialog"><button class="dkc-close" aria-label="إغلاق">×</button></form><div id="dkcDialogBody"></div></dialog><div class="dkc-toast" role="status" id="dkcToast" hidden></div>
</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
@foreach(['featured-products.css' => 'home/featured-products.css','catalog.css' => 'catalog/catalog.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
@foreach(['catalog.js' => 'catalog/catalog.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
