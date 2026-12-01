@extends('layouts.front')
@section('title','المجموعات الملكية | دار الكردي')
@section('main_class','dkc-main')
@section('content')
@php
$categories=['all'=>'جميع القطع','plated'=>'المطليات','silver'=>'الفضيات','watches'=>'الساعات','zircon'=>'الزركونات','rings'=>'الخواتم'];
$products=[
[1,'أقراط فيونكة كريستال','plated',12500,0,7],
[2,'عقد زهرة اللؤلؤ','silver',12000,15000,2],
[3,'ساعة ذهبية أنيقة','watches',25600,32000,1],
[4,'سوار الوردة الذهبية','plated',18500,0,3],
[5,'أقراط زركون براقة','zircon',12000,16000,5],
[6,'خاتم حجر لامع','rings',19600,28000,4],
[7,'قلادة قطرة الزركون','zircon',16500,0,6],
];
@endphp
<section id="dkCatalog" class="dkc" data-url="{{ route('front.products') }}">
<nav class="dkc-crumb" aria-label="مسار الصفحة"><a href="{{ url('/') }}">الرئيسية</a><span> / </span><span>المجموعات الملكية</span></nav>
<div class="dkc-hero"><div class="dkc-hero-copy"><span class="dkc-eyebrow">✦ دار الكردي · المجموعات الملكية</span><h1 id="dkcTitle">أناقة تُروى بالتفاصيل</h1><p>اختاري قطعتك من مجموعاتنا، واستكشفي التفاصيل التي تليق بإطلالتكِ.</p></div><div class="dkc-hero-art is-all" data-all-image="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" aria-hidden="true"><img id="dkcHeroImage" src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt=""><span class="dkc-orbit"></span><span class="dkc-jewel">✧</span></div></div>
<div class="dkc-dock luxury-categories"><div class="dkc-section-label"><i class="bi bi-grid"></i><div><strong>اختاري مجموعتكِ</strong><small>لكل ذوق حكاية</small></div></div><div class="dkc-cats" aria-label="أقسام المتجر">@foreach($categories as $key=>$label)<button type="button" class="category-card" data-cat="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}"><span class="category-frame"><span class="frame-glow"></span>@if($key==='all')<span class="dkc-cat-all"><i class="bi bi-grid-3x3-gap"></i></span>@else<img src="{{ asset('assets/images/front/categories/cat-'.array_search($key,array_keys($categories)).'.webp') }}" alt="">@endif<span class="category-orbit"></span><span class="dak-stars" aria-hidden="true"><span class="dak-star dak-star--1">✦</span><span class="dak-star dak-star--2">✦</span><span class="dak-star dak-star--3">✦</span><span class="dak-star dak-star--4">✦</span></span></span><strong>{{ $label }}</strong></button>@endforeach</div></div>
<div class="dkc-collection" id="dkcCollection"><div class="dkc-command"><div class="dkc-command-row"><label class="dkc-search"><i class="bi bi-search"></i><span><small>ابحثي عن قطعتكِ</small><input type="search" id="dkcSearch" placeholder="اسم المنتج أو القسم..." aria-label="البحث عن منتج"></span></label><button type="button" id="dkcToggle" aria-label="الفلاتر المتقدمة" aria-expanded="false" aria-controls="dkcAdvanced"><i class="bi bi-sliders2"></i><span><strong>الفلاتر المتقدمة</strong><small>تصفية وترتيب حسب ذوقكِ</small></span><b id="dkcFilterCount" hidden>0</b><i class="bi bi-chevron-down"></i></button></div><div id="dkcAdvanced" class="dkc-advanced" inert><div class="dkc-advanced-inner"><div class="dkc-advanced-head"><div class="dkc-filter-intro"><i class="bi bi-stars"></i><span><strong>تصفية ذكية</strong><small>اجمعي الخيارات التي تناسبكِ، واتجاه السعر خيار واحد فقط</small></span></div><button type="button" id="dkcReset">مسح الفلاتر</button></div><div class="dkc-chips"><button type="button" data-mode="offers" aria-pressed="false"><i class="bi bi-tag"></i><span>عليها خصم<small>العروض الحالية</small></span></button><button type="button" data-filter="new" aria-pressed="false"><i class="bi bi-stars"></i><span>وصل حديثًا<small>جديد المجموعة</small></span></button><button type="button" data-filter="best" aria-pressed="false"><i class="bi bi-award"></i><span>الأكثر مبيعًا<small>مختارات رائجة</small></span></button><button type="button" data-sort="low" aria-pressed="false"><i class="bi bi-arrow-down"></i><span>الأقل سعرًا<small>ترتيب تصاعدي</small></span></button><button type="button" data-sort="high" aria-pressed="false"><i class="bi bi-arrow-up"></i><span>الأعلى سعرًا<small>ترتيب تنازلي</small></span></button></div></div></div></div>
<p class="dkc-count" id="dkcCount" aria-live="polite"></p><div class="dkc-grid" id="dkcGrid" tabindex="0" aria-label="المنتجات، اسحبي أفقيًا على الهاتف">
@foreach($products as [$id,$name,$cat,$price,$old,$rank])
<article class="dkc-card dk-product" data-id="{{ $id }}" data-category="{{ $cat }}" data-name="{{ $name }}" data-price="{{ $price }}" data-old="{{ $old }}" data-rank="{{ $rank }}" data-category-name="{{ $categories[$cat] }}"><div class="dkc-photo dk-product__media"><a class="dkc-image" href="{{ route('front.product.details', $id) }}" aria-label="تفاصيل {{ $name }}"><img src="{{ asset('assets/images/front/products/featured-'.$id.'.webp') }}" alt="{{ $name }}" loading="lazy" width="560" height="730"></a><span class="dkc-tag dk-product__tag">{{ $old ? 'خصم '.round(100*(1-$price/$old)).'%' : 'وصل حديثًا' }}</span><button class="dkc-heart dk-product__heart" type="button" data-favorite aria-label="المفضلة: {{ $name }}" aria-pressed="false"><i class="bi bi-heart"></i></button><a class="dkc-detail-link" href="{{ route('front.product.details', $id) }}">عرض التفاصيل <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div><div class="dkc-info dk-product__info"><h3><a href="{{ route('front.product.details', $id) }}">{{ $name }}</a></h3><div class="dk-product__bottom"><div class="dk-product__price">{{ number_format($price) }} <small>ر.ي</small>@if($old)<del>{{ number_format($old) }}</del>@endif</div><button class="dk-product__cart" type="button" data-add aria-label="إضافة {{ $name }} للحقيبة"><i class="bi bi-bag-plus"></i></button></div></div></article>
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
