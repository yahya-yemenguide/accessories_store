@foreach(['featured-products.css' => 'home/featured-products.css','catalog.css' => 'catalog/catalog.css','customer-favorites.css' => 'customer/customer-favorites.css'] as $file => $filePath)
<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>
@endforeach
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
<section class="dkc dkfav" id="dkFavorites">
<div class="dkfav-tools"><label><i class="bi bi-search"></i><input type="search" placeholder="ابحثي في مفضلتكِ" aria-label="بحث في المفضلة"></label><select aria-label="ترتيب القطع"><option value="new">آخر إضافة</option><option value="low">الأقل سعرًا</option><option value="high">الأعلى سعرًا</option></select></div>
<nav class="dkfav-tabs" aria-label="تصفية المفضلة">@foreach($categories as $key=>$label)<button type="button" data-fav-cat="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $key==='all'?'الكل':$label }}</button>@endforeach</nav>
<p class="dkc-count" id="dkfavCount" role="status"></p><div class="dkc-grid" tabindex="0" aria-label="القطع المحفوظة">
@foreach($products as [$id,$name,$cat,$price,$old,$rank])
<article hidden class="dkc-card dk-product" data-id="{{ $id }}" data-category="{{ $cat }}" data-name="{{ $name }}" data-price="{{ $price }}" data-old="{{ $old }}" data-rank="{{ $rank }}" data-category-name="{{ $categories[$cat] }}"><div class="dkc-photo dk-product__media"><span class="dkc-image"><img src="{{ asset('assets/images/front/products/featured-'.$id.'.webp') }}" alt="{{ $name }}" loading="lazy" width="560" height="730"></span><span class="dkc-tag dk-product__tag">{{ $old ? 'خصم '.round(100*(1-$price/$old)).'%' : 'وصل حديثًا' }}</span><button class="dkc-heart dk-product__heart" type="button" data-favorite aria-label="المفضلة: {{ $name }}" aria-pressed="true"><i class="bi bi-heart-fill"></i></button><a class="dkc-detail-link" href="{{ route('front.product.details', $id) }}">عرض التفاصيل <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div><div class="dkc-info dk-product__info"><h3>{{ $name }}</h3><div class="dk-product__bottom"><div class="dk-product__price">{{ number_format($price) }} <small>ر.ي</small>@if($old)<del>{{ number_format($old) }}</del>@endif</div><button class="dk-product__cart" type="button" data-add aria-label="إضافة {{ $name }} للحقيبة"><i class="bi bi-bag-plus"></i></button></div></div></article>
@endforeach
</div><p class="dkfav-hint" hidden></p>
<div class="dkfav-empty" hidden><div class="dkfav-art" aria-hidden="true"><span class="dkfav-orbit"></span><i class="bi bi-heart-fill"></i><b>✦</b></div><h3></h3><p></p><a class="dkc-gold" href="{{ route('front.products') }}">اكتشفي التشكيلة <i class="bi bi-arrow-left"></i></a><button type="button" class="dkfav-reset">إعادة ضبط البحث</button></div>
<div class="dkfav-toast" hidden><span role="status"></span><button type="button" hidden>تراجع</button></div></section>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-favorites.js')) !!}</script>
