<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<script>window.DarIdentity = {{ \Illuminate\Support\Js::from(\App\Services\Shared\System\StoreIdentity::current()) }};</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ app(\App\Services\Shared\System\StoreIdentity::class)->data()['icon'] }}">
<meta name="dar-live-base" content="{{ url('/') }}">
<script>{!! file_get_contents(resource_path('js/shared/dar-live.js')) !!}</script>
@if(auth()->check() && auth()->user()->account_type === 'customer' && app(\App\Services\Front\Auth\CustomerAccess::class)->allowed(auth()->user()))
<meta name="dk-chat-activity" content="customer/chat/activity">
<script>{!! file_get_contents(resource_path('js/shared/chat-activity.js')) !!}</script>
@endif
@if(auth()->check() && auth()->user()->account_type === 'customer' && app(\App\Services\Front\Auth\CustomerAccess::class)->allowed(auth()->user()))
<script>window.DarCustomerPreferences = @json(app(\App\Services\Front\Customer\CustomerPreferences::class)->get((int) auth()->id()));try{localStorage.setItem('dkc-settings-v1',JSON.stringify(window.DarCustomerPreferences))}catch(e){}</script>
@endif
<script>window.DarDisplayConfig = @json(app(\App\Services\Shared\System\StoreDisplay::class)->data());</script>
<script>{!! file_get_contents(resource_path('js/front/common/store-display.js')) !!}</script>

    <meta name="theme-color" content="#3b1e13">
    @php
      $seoIdentity=app(\App\Services\Shared\System\StoreIdentity::class)->data();
      $seoPublic=request()->is('/')||request()->routeIs('front.products','front.product.details','front.info');
      $seoSearch=request()->routeIs('front.products')&&request()->filled('q');
      $seoTitle=trim($__env->yieldContent('title',$seoIdentity['name']));
      $seoDescription=\Illuminate\Support\Str::limit(trim(strip_tags($__env->yieldContent('meta_description',$seoIdentity['name'].' '.$seoIdentity['subtitle'].' — '.$seoIdentity['tagline']))),160,'');
      $seoCanonical=trim($__env->yieldContent('canonical',url()->current()));
      $seoImage=trim($__env->yieldContent('og_image',$seoIdentity['mark']));
    @endphp
    <title>{{ $seoTitle }}</title>
    @if($seoPublic)
      @if($seoSearch)<meta name="robots" content="noindex, follow">@endif
      <meta name="description" content="{{ $seoDescription }}">
      <link rel="canonical" href="{{ $seoCanonical }}">
      <meta property="og:title" content="{{ $seoTitle }}">
      <meta property="og:description" content="{{ $seoDescription }}">
      <meta property="og:url" content="{{ $seoCanonical }}">
      <meta property="og:image" content="{{ $seoImage }}">
      <meta property="og:type" content="{{ request()->routeIs('front.product.details') ? 'product' : 'website' }}">
    @else
      <meta name="robots" content="noindex, nofollow">
    @endif
    <style>{!! file_get_contents(resource_path('css/front/components/royal-preloader.css')) !!}</style>
    <script>{!! file_get_contents(resource_path('js/front/components/royal-preloader.js')) !!}</script>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
    @foreach (['base.css' => 'common/base.css', 'header.css' => 'components/header.css', 'sidebar.css' => 'components/sidebar.css', 'hero.css' => 'home/hero.css', 'categories.css' => 'home/categories.css', 'royal-scrollbar.css' => 'common/royal-scrollbar.css', 'catalog-links.css' => 'catalog/catalog-links.css'] as $styleFile => $styleFilePath)
        <style data-front-css="{{ $styleFile }}">{!! file_get_contents(resource_path('css/front/' . $styleFilePath)) !!}</style>
    @endforeach
    @stack('styles')
    <link rel="manifest" href="{{ route('front.manifest') }}">
    <meta name="dk-pwa-base" content="{{ rtrim(asset('sw.js'), '/') }}">
    <script>{!! file_get_contents(resource_path('js/front/pwa/pwa-manifest.js')) !!}</script>
    <link rel="apple-touch-icon" href="{{ route('front.identity.icon',['size'=>192,'v'=>\App\Services\Shared\System\StoreIdentity::current()['revision']]) }}">
    <style>{!! file_get_contents(resource_path('css/front/pwa/pwa.css')) !!}</style>
</head>
<body class="front-body" data-catalog-url="{{ route('front.products') }}" data-cart-state="{{ route('front.cart.state') }}" data-cart-change="{{ route('front.cart.change') }}" data-cart-url="{{ route('front.cart') }}" data-brand-image="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}">
    @include('front.components.royal-preloader')
    @include('front.components.sidebar')
    <div class="front-page-shell" id="frontPageShell">
        <div class="front-sticky-shell" id="frontStickyShell">
            @include('front.components.announcement-bar')
            @include('front.components.header')
        </div>
        <main class="front-main @yield('main_class')">@yield('content')</main>
        @yield('page_footer')
    </div>
    @foreach (['header.js' => 'components/header.js', 'sidebar.js' => 'components/sidebar.js', 'hero.js' => 'home/hero.js', 'categories.js' => 'home/categories.js', 'royal-scrollbar.js' => 'common/royal-scrollbar.js'] as $scriptFile => $scriptFilePath)
        <script data-front-js="{{ $scriptFile }}">{!! file_get_contents(resource_path('js/front/' . $scriptFilePath)) !!}</script>
    @endforeach
    @stack('scripts')
    <script>{!! file_get_contents(resource_path('js/front/catalog/catalog-links.js')) !!}</script>
    @include('front.components.pwa')
    <script>{!! file_get_contents(resource_path('js/front/pwa/pwa.js')) !!}</script>
</body>
</html>
