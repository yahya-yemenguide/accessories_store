@if(count($royalBestSellers))
<section class="ak-best" id="akBestSellers" aria-labelledby="akBestTitle" dir="rtl">
    <div class="ak-best__halo" aria-hidden="true"></div>
    <div class="ak-best__filigree ak-best__filigree--right" aria-hidden="true">✦</div>
    <div class="ak-best__filigree ak-best__filigree--left" aria-hidden="true">✦</div>
    <div class="ak-best__header">
        <div class="ak-best__signature" aria-hidden="true"><span>✧</span><i></i><span>✧</span></div>
        <div class="ak-best__heading">
            <span class="ak-best__eyebrow">{{ \App\Services\Shared\System\StoreIdentity::current()['name'] }} · SIGNATURE COLLECTION</span>
            <h2 id="akBestTitle"><i class="bi bi-gem" aria-hidden="true"></i> الأكثر مبيعًا <i class="bi bi-gem" aria-hidden="true"></i></h2>
            <p>اختيارات تتألق بحضورها وتفاصيلها</p>
        </div>
        <div class="ak-best__seal" aria-hidden="true"><span>✦</span><img src="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="" width="28" height="28" style="object-fit:contain"></div>
    </div>
    <div class="ak-best__divider" aria-hidden="true"><span>✦</span></div>

    <div class="ak-best__viewport" id="akBestViewport" tabindex="0" role="region" aria-label="المنتجات المميزة، اسحب أفقيًا لرؤية المزيد">
        <div class="ak-best__track">
            @foreach ($royalBestSellers as $i => $product)
                <article data-id="{{ $product['id'] }}" class="ak-best__card {{ $i < 3 ? 'ak-best__card--royal' : '' }}" style="--ak-order: {{ $i }};" aria-label="{{ $product['name'] }}">
                    <div class="ak-best__photo">
                        <img src="{{ $product['main'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="{{ $product['name'] }}" loading="lazy" width="560" height="730">
                        <span class="ak-best__number" aria-label="الترتيب {{ $i + 1 }}">{{ str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="ak-best__glint" aria-hidden="true">✦</span>
                    </div>
                    <div class="ak-best__details">
                        <span class="ak-best__category">{{ $product['category'] }}</span>
                        <h3>{{ $product['name'] }}</h3>
                        <div class="ak-best__price" data-dar-money="{{ ($product['display_price']??$product['price']) }}"><span data-dar-value>{{ number_format(($product['display_price']??$product['price']),fmod(($product['display_price']??$product['price']),1)?2:0) }}</span> <small data-dar-unit>ر.ي</small>@if(!empty($product['original_price'])) <del data-dar-money="{{ $product['original_price'] }}" data-dar-no-unit>{{ number_format($product['original_price']) }}</del>@endif</div>
                        <button type="button" class="dk-product__cart" aria-label="إضافة {{ $product['name'] }} إلى السلة"><i class="bi bi-bag-plus" aria-hidden="true"></i></button>
                    </div>
                </article>
            @endforeach
        </div>
    </div>

    <div class="ak-best__navigation" aria-label="مؤشر استكشاف المنتجات">
        <span class="ak-best__caption">تصفّح المجموعة</span>
        <div class="ak-best__meter" id="akBestMeter" role="slider" tabindex="0" aria-label="تمرير المنتجات أفقيًا" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
            <span class="ak-best__meter-rail"><span class="ak-best__meter-fill"></span><span class="ak-best__meter-jewel">◆</span></span>
        </div>
        <span class="ak-best__count" id="akBestCount" aria-live="off"><b>01</b> / {{ count($royalBestSellers) }}</span>
    </div>
    
</section>


@endif
