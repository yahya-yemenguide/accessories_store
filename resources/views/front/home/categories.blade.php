@if(!empty($storeCategories))
<section class="luxury-categories" id="luxuryCategories">
    <div class="categories-shell">
        <div class="categories-heading">
            <span class="categories-kicker">مختارات {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</span>
            <h2>تسوّقي حسب الأقسام</h2>
            <p>اختاري ما يليق بذوقك من مجموعاتنا الراقية</p>
        </div>

        <div class="categories-row" data-categories-track>
            @foreach($storeCategories as $category)
            <a href="{{ route('front.products',['category'=>$category['id']]) }}" class="category-card" data-cat-id="{{ $category['id'] }}">
                <div class="category-frame"><div class="frame-glow"></div>
                    <img src="{{ $category['cover'] ?? \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="{{ $category['name'] }}">
                </div>
                <h3>{{ $category['name'] }}</h3>@if($category['description'])<span>{{ $category['description'] }}</span>@endif
            </a>
            @endforeach
        </div>

        <div class="categories-footer-line">
            <span></span><i class="bi bi-stars"></i><span></span>
        </div>
    </div>
</section>


@endif

