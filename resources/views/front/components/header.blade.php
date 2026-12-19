@php
$dkIdentity=app(\App\Services\Shared\System\StoreIdentity::class)->data();
    $dkCustomer = auth()->check() && app(\App\Services\Front\Auth\CustomerAccess::class)->allowed(auth()->user());
    $dkAccountUrl = $dkCustomer ? route('front.customer.panel',['section'=>'profile']) : route('front.account');
    $dkAccountLabel = $dkCustomer ? 'حسابي' : 'تسجيل الدخول';
    if(auth()->check() && in_array(auth()->user()->account_type,['admin','employee'],true)) {
        $dkAccountUrl=route('admin.preview'); $dkAccountLabel='لوحة الإدارة';
    }
@endphp
<header data-dk-customer="{{ $dkCustomer ? '1' : '0' }}" class="front-header" id="siteHeader">
    <span class="royal-silk-texture" aria-hidden="true"></span>
    <span class="royal-gloss-sweep" aria-hidden="true"></span>
    <div class="front-header-inner">
        <button type="button" class="menu-toggle-btn" id="menuToggleBtn" aria-label="فتح القائمة" aria-controls="mobileSidebar" aria-expanded="false">
            <span class="menu-lines" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <a class="brand-logo kurdi-brand" href="{{ url('/') }}" aria-label="{{ $dkIdentity['name'] }} - الرئيسية">
            <img class="kurdi-brand__mark" src="{{ $dkIdentity['mark'] }}" alt="" width="110" height="100">
            <span class="kurdi-brand__type"><strong>{{ $dkIdentity['name'] }}</strong><small>{{ $dkIdentity['subtitle'] }}</small></span>
        </a>
        <nav class="mobile-actions" aria-label="روابط الحساب والتسوق">
            <a class="header-icon-btn dk-profile-orb" href="{{ $dkAccountUrl }}" aria-label="{{ $dkAccountLabel }}" title="{{ $dkAccountLabel }}"><i class="bi bi-person" aria-hidden="true"></i></a>
            <a class="header-icon-btn cart-btn" href="{{ route('front.cart') }}" aria-label="حقيبة التسوق" title="حقيبة التسوق"><i class="bi bi-cart3" aria-hidden="true"></i><span class="badge-dot" aria-label="صفر عناصر">0</span></a>
            @if($dkCustomer)
            <button type="button" class="header-icon-btn dkn-trigger" aria-label="الإشعارات" aria-haspopup="dialog" aria-expanded="false" aria-controls="dknQuick"><i class="bi bi-bell" aria-hidden="true"></i><span class="dkn-count" hidden></span></button>
            @endif
        </nav>
        @include('front.components.search-bar')
    </div>
    <nav class="desktop-nav" aria-label="التنقل الرئيسي">
        @foreach(\App\Services\Shared\Marketing\MarketingPublic::navigation() as $navKey)
        @switch($navKey)
        @case('home')
        <a class="desktop-nav-link active" href="{{ url('/') }}" data-nav-section="home"><i class="bi bi-house-door-fill" aria-hidden="true"></i><span>الرئيسية</span></a>

        @break
        @case('categories')
        <div class="dk-nav-dropdown" id="dkDesktopCategories">
            <button type="button" class="desktop-nav-link dk-nav-dropdown__trigger" aria-expanded="false" aria-haspopup="true" aria-controls="dkDesktopCategoryMenu"><i class="bi bi-grid" aria-hidden="true"></i><span>الأقسام</span><i class="bi bi-chevron-down dk-nav-dropdown__chevron" aria-hidden="true"></i></button>
            <div class="dk-nav-dropdown__panel" id="dkDesktopCategoryMenu">
                <a href="{{ url('/') }}#luxuryCategories" class="dk-nav-dropdown__all"><i class="bi bi-grid-3x3-gap"></i> جميع الأقسام</a>
            @foreach(($storeCategories ?? app(\App\Services\Shared\Catalog\CatalogData::class)->categories(true)) as $category)
            <a href="{{ route('front.products',['category'=>$category['id']]) }}"><i class="bi bi-gem"></i> {{ $category['name'] }}</a>
            @endforeach
            </div>
        </div>

        @break
        @case('new')
        <a class="desktop-nav-link" href="{{ url('/') }}#featuredProducts" data-nav-section="featuredProducts"><i class="bi bi-stars" aria-hidden="true"></i><span>المضاف حديثًا</span></a>
        @break
        @case('best')
        <a class="desktop-nav-link" href="{{ url('/') }}#akBestSellers" data-nav-section="akBestSellers"><i class="bi bi-award" aria-hidden="true"></i><span>الأكثر مبيعًا</span></a>
        @break
        @case('offers')
        <a class="desktop-nav-link" href="{{ url('/') }}#akOffers" data-nav-section="akOffers"><i class="bi bi-tag-fill" aria-hidden="true"></i><span>العروض والخصومات</span></a>
        @break
        @case('contact')
        <a class="desktop-nav-link" href="{{ url('/') }}#darContact" data-nav-section="darContact"><i class="bi bi-headset" aria-hidden="true"></i><span>تواصل معنا</span></a>
        @break
        @endswitch
        @endforeach
        @guest
        <a class="desktop-nav-link dk-account-cta" href="{{ route('front.account') }}" data-nav-section="account"><i class="bi bi-person-circle dk-account-emblem" aria-hidden="true"></i><span>تسجيل الدخول</span><i class="bi bi-stars dk-account-spark" aria-hidden="true"></i></a>
        @endguest
    </nav>
    <span class="royal-center-jewel" aria-hidden="true">✦</span>
</header>
@if($dkCustomer && request()->is('/') && session()->pull('dar.profile_tip',false))
<div id="dkProfileGuide" class="dk-profile-guide" hidden role="status">
  <i class="bi bi-arrow-up-circle-fill dk-guide-arrow" aria-hidden="true"></i>
  <div><strong>حسابكِ، عالمكِ الخاص ✦</strong><small>تابعي طلباتكِ وعناوينكِ ومحادثاتكِ من هنا</small></div>
  <button type="button" aria-label="إغلاق التلميح"><i class="bi bi-x-lg"></i></button>
</div>
@endif
<style>{!! file_get_contents(resource_path('css/front/components/royal-navigation.css')) !!}</style>
<script>{!! file_get_contents(resource_path('js/front/components/royal-navigation.js')) !!}</script>

<style data-dk-header-shared>{!! file_get_contents(resource_path('css/front/components/header-shared.css')) !!}</style>
<script>{!! file_get_contents(resource_path('js/front/components/header-shared.js')) !!}</script>

@if($dkCustomer)
@include('front.components.notifications')
@endif

