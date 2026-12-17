<div class="search-shell">
    <form class="search-bar-form" role="search" action="{{ route('front.products') }}" method="get" id="frontSearchForm">
        <input class="search-input" id="searchInput" type="search" name="q" placeholder="ابحثي عن منتجك المفضل..." aria-label="البحث عن المنتجات" autocomplete="off">
        <button class="search-btn" type="submit" aria-label="بحث"><i class="bi bi-search" aria-hidden="true"></i></button>
    </form>
    @if(is_file(resource_path('css/front/common/client-theme.css')) && is_file(resource_path('js/front/common/client-theme.js')))
        <button class="dk-theme-toggle" data-dk-theme-toggle type="button" aria-label="تفعيل الوضع الليلي" aria-pressed="false" title="تفعيل الوضع الليلي"><i class="bi bi-moon-stars" data-dk-theme-icon aria-hidden="true"></i></button>
    @endif
</div>

