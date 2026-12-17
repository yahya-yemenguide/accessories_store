@php
    $drawerCustomer=auth()->check() && app(\App\Services\Front\Auth\CustomerAccess::class)->allowed(auth()->user());
    $drawerStaff=auth()->check() && in_array(auth()->user()->account_type,['admin','employee'],true);
@endphp
<aside class="mobile-sidebar dk-royal-drawer" id="mobileSidebar" aria-hidden="true" inert>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
  <div class="sidebar-panel dk-royal-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="sidebarTitle" tabindex="-1">
    <div class="dk-royal-drawer__glow" aria-hidden="true"></div>
    <div class="dk-royal-drawer__inner">
      <div class="sidebar-top dk-royal-drawer__top">
        <div class="dk-royal-drawer__identity">
          <img src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt="" width="54" height="54">
          <span><strong>دار الكردي</strong><small>للإكسسوارات</small></span>
        </div>
        <h2 id="sidebarTitle" class="visually-hidden">القائمة الرئيسية - دار الكردي</h2>
        <button type="button" class="sidebar-close dk-royal-drawer__close" id="sidebarCloseBtn" aria-label="إغلاق القائمة"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
      </div>
      <div class="dk-royal-drawer__seal" aria-hidden="true"><span></span><b>✦</b><span></span></div>
      <nav class="sidebar-nav dk-royal-drawer__nav" aria-label="روابط المتجر">
        <a class="sidebar-link dk-royal-drawer__link dk-account-cta dk-account-drawer" href="{{ $drawerCustomer ? route('front.customer.panel',['section'=>'profile']) : ($drawerStaff ? route('admin.preview') : route('front.account')) }}" data-nav-section="account"><span class="sidebar-item-icon"><i class="bi bi-person-circle" aria-hidden="true"></i></span><span>{{ $drawerCustomer ? 'حسابي' : ($drawerStaff ? 'لوحة الإدارة' : 'تسجيل الدخول') }}</span><i class="bi bi-stars dk-royal-drawer__arrow" aria-hidden="true"></i></a>
        @if($drawerCustomer)
        @foreach([['orders','box-seam','طلباتي'],['favorites','heart','المفضلة']] as $link)
        <a class="sidebar-link dk-royal-drawer__link" href="{{ route('front.customer.panel',['section'=>$link[0]]) }}"><span class="sidebar-item-icon"><i class="bi bi-{{ $link[1] }}"></i></span><span>{{ $link[2] }}</span><i class="bi bi-arrow-up-left dk-royal-drawer__arrow"></i></a>
        @endforeach
        <a class="sidebar-link dk-royal-drawer__link" href="{{ route('front.notifications') }}"><span class="sidebar-item-icon"><i class="bi bi-bell"></i></span><span>الإشعارات</span><i class="bi bi-arrow-up-left dk-royal-drawer__arrow"></i></a>
        @endif
        <a class="sidebar-link dk-royal-drawer__link" href="{{ url('/') }}"><span class="sidebar-item-icon"><i class="bi bi-house-door-fill" aria-hidden="true"></i></span><span>الرئيسية</span><i class="bi bi-arrow-up-left dk-royal-drawer__arrow" aria-hidden="true"></i></a>
        <div class="dk-sidebar-categories dk-royal-drawer__categories" id="dkSidebarCategories">
          <button class="sidebar-link dk-sidebar-categories__toggle dk-royal-drawer__link dk-royal-drawer__toggle" type="button" aria-expanded="false" aria-controls="dkSidebarCategoryMenu"><span class="sidebar-item-icon"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span><span>الأقسام</span><i class="bi bi-chevron-down dk-royal-drawer__arrow" aria-hidden="true"></i></button>
          <div class="dk-sidebar-categories__list dk-royal-drawer__subnav" id="dkSidebarCategoryMenu" hidden>
            <a class="dk-sidebar-subnav" href="{{ url('/') }}#luxuryCategories"><i class="bi bi-grid" aria-hidden="true"></i>كل الأقسام</a>
            @foreach(($storeCategories ?? app(\App\Services\Shared\Catalog\CatalogData::class)->categories(true)) as $category)
            <a class="dk-sidebar-subnav" href="{{ route('front.products',['category'=>$category['id']]) }}"><i class="bi bi-gem"></i> {{ $category['name'] }}</a>
            @endforeach
          </div>
        </div>
        @foreach ([['featuredProducts','bi-stars','المضاف حديثًا'],['akBestSellers','bi-award','الأكثر مبيعًا'],['akOffers','bi-tag','العروض والخصومات'],['darContact','bi-envelope-paper-heart','تواصل معنا']] as $item)
          <a class="sidebar-link dk-royal-drawer__link" href="{{ url('/') }}#{{ $item[0] }}"><span class="sidebar-item-icon"><i class="bi {{ $item[1] }}" aria-hidden="true"></i></span><span>{{ $item[2] }}</span><i class="bi bi-arrow-up-left dk-royal-drawer__arrow" aria-hidden="true"></i></a>
        @endforeach
      </nav>
      <div class="dk-royal-drawer__signature" aria-hidden="true"><span>✧</span> DAR AL-KURDI <span>✧</span></div>
    </div>
  </div>
</aside>
<style data-dk-royal-drawer>{!! file_get_contents(resource_path('css/front/components/sidebar-royal-v2.css')) !!}</style>
