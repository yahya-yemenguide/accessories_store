@if(!empty($featured))
@php
$newIdentity=app(\App\Services\Shared\System\StoreIdentity::class)->data();
@endphp
<section class="dk-products" id="featuredProducts" aria-labelledby="dkProductsTitle" dir="rtl">
  <div class="dk-products__head">
    <div class="dk-products__ornament" aria-hidden="true">✦ <span></span> ✦</div>
    <div class="dk-products__title-group">
      <div class="dk-products__eyebrow">جديد {{ $newIdentity['name'] }}</div>
      <h2 id="dkProductsTitle"><i class="bi bi-stars" aria-hidden="true"></i> المضاف حديثًا</h2>
    </div>
    <a class="dk-products__all" href="{{ route('front.products',['fresh'=>1]) }}" aria-label="عرض كل المنتجات">عرض الكل <i class="bi bi-arrow-left" aria-hidden="true"></i></a>
  </div>
  <p class="dk-products__sub">{{ $newIdentity['name'] }}</p>
  <div class="dk-products__viewport" id="dkProductsViewport" tabindex="0" role="region" aria-label="تصفّح المنتجات بالسحب يمينًا ويسارًا">
    <div class="dk-products__track">
      @foreach($featured as $index => $product)
      <article class="dk-product" data-id="{{ $product['id'] }}">
        <div class="dk-product__media">
          <img src="{{ $product['main'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="{{ $product['name'] }}" loading="lazy" width="560" height="730">
          <span class="dk-product__tag">{{ $product['qty']===0?'نفد':($product['fresh']?'وصل حديثًا':'متوفر') }}</span>
          <button class="dk-product__heart" type="button" aria-label="إضافة {{ $product['name'] }} إلى المفضلة" aria-pressed="false"><i class="bi bi-heart" aria-hidden="true"></i></button>
        </div>
        <div class="dk-product__info">
          <h3>{{ $product['name'] }}</h3>
          <div class="dk-product__bottom">
            <span class="dk-product__price" dir="rtl" data-dar-money="{{ ($product['display_price']??$product['price']) }}">{{ number_format(($product['display_price']??$product['price']),fmod(($product['display_price']??$product['price']),1)?2:0) }} <small data-dar-unit>ر.ي</small>@if(!empty($product['original_price'])) <del data-dar-money="{{ $product['original_price'] }}" data-dar-no-unit>{{ number_format($product['original_price']) }}</del>@endif</span>
            <button class="dk-product__cart" type="button" aria-label="إضافة {{ $product['name'] }} إلى السلة"><i class="bi bi-bag-plus" aria-hidden="true"></i></button>
          </div>
        </div>
      </article>
      @endforeach
    </div>
  </div>
  <div class="dk-products__ruler" id="dkProductsRuler" role="slider" tabindex="0" aria-label="مسطرة التنقل بين المنتجات" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
    <div class="dk-products__ruler-line"><div class="dk-products__ruler-fill"></div><div class="dk-products__ruler-thumb"><span>✦</span></div></div>
    <span class="dk-products__hint">اسحبي لاستكشاف المزيد</span>
  </div>
</section>


@endif

