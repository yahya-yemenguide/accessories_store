@foreach(['featured-products.css' => 'home/featured-products.css','catalog.css' => 'catalog/catalog.css','customer-favorites.css' => 'customer/customer-favorites.css'] as $file => $filePath)
<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>
@endforeach
@php
$catalog=app(\App\Services\Shared\Catalog\CatalogData::class);
$categories=['all'=>'جميع القطع']+array_column($catalog->categories(true),'name','id');
$storeProducts=app(\App\Services\Front\Catalog\PricePreview::class)->products($catalog->products(true),auth()->user());
@endphp
<section class="dkc dkfav" id="dkFavorites">
<div class="dkfav-tools"><label><i class="bi bi-search"></i><input type="search" placeholder="ابحثي في مفضلتكِ" aria-label="بحث في المفضلة"></label><select aria-label="ترتيب القطع"><option value="new">آخر إضافة</option><option value="low">الأقل سعرًا</option><option value="high">الأعلى سعرًا</option></select></div>
<nav class="dkfav-tabs" aria-label="تصفية المفضلة">@foreach($categories as $key=>$label)<button type="button" data-fav-cat="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $key==='all'?'الكل':$label }}</button>@endforeach</nav>
<p class="dkc-count" id="dkfavCount" role="status"></p><div class="dkc-grid" tabindex="0" aria-label="القطع المحفوظة">
@foreach($storeProducts as $p)@php([$id,$name,$cat,$price,$old,$rank]=[$p['id'],$p['name'],$p['cat'],$p['display_price'],$p['original_price'],$p['sold']])
<article hidden class="dkc-card dk-product" data-id="{{ $id }}" data-category="{{ $cat }}" data-name="{{ $name }}" data-price="{{ $price }}" data-old="{{ $old }}" data-rank="{{ $rank }}" data-category-name="{{ $categories[$cat] }}"><div class="dkc-photo dk-product__media"><span class="dkc-image"><img src="{{ $p['main'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="{{ $name }}" loading="lazy" width="560" height="730"></span><span class="dkc-tag dk-product__tag">{{ $p['qty']?'متوفر':'نفد' }}</span><button class="dkc-heart dk-product__heart" type="button" data-favorite aria-label="المفضلة: {{ $name }}" aria-pressed="true"><i class="bi bi-heart-fill"></i></button><a class="dkc-detail-link" href="{{ route('front.product.details', $id) }}">عرض التفاصيل <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div><div class="dkc-info dk-product__info"><h3>{{ $name }}</h3><div class="dk-product__bottom"><div class="dk-product__price" data-dar-money="{{ $price }}">{{ number_format($price,fmod($price,1)?2:0) }} <small data-dar-unit>ر.ي</small>@if($old)<del data-dar-money="{{ $old }}" data-dar-no-unit>{{ number_format($old) }}</del>@endif</div><button class="dk-product__cart" type="button" data-add aria-label="إضافة {{ $name }} للحقيبة"><i class="bi bi-bag-plus"></i></button></div></div></article>
@endforeach
</div><p class="dkfav-hint" hidden></p>
<div class="dkfav-empty" hidden><div class="dkfav-art" aria-hidden="true"><span class="dkfav-orbit"></span><i class="bi bi-heart-fill"></i><b>✦</b></div><h3></h3><p></p><a class="dkc-gold" href="{{ route('front.products') }}">اكتشفي التشكيلة <i class="bi bi-arrow-left"></i></a><button type="button" class="dkfav-reset">إعادة ضبط البحث</button></div>
<div class="dkfav-toast" hidden><span role="status"></span><button type="button" hidden>تراجع</button></div></section>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-favorites.js')) !!}</script>
