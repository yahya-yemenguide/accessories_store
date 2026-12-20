<!doctype html>
<html lang="ar" dir="rtl"><head>
<script>window.DarIdentity = {{ \Illuminate\Support\Js::from(\App\Services\Shared\System\StoreIdentity::current()) }};</script>
<script>try{document.documentElement.dataset.dkaCompact=localStorage.getItem("dk-account-compact")==="1"?"1":"0"}catch(e){document.documentElement.dataset.dkaCompact="0"}</script><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content"><meta name="csrf-token" content="{{ csrf_token() }}">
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
<meta name="theme-color" content="#45261a"><title>@yield('title') | {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</title>
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}"><link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">@foreach (['base.css' => 'common/base.css','header.css' => 'components/header.css','sidebar.css' => 'components/sidebar.css','hero.css' => 'home/hero.css','categories.css' => 'home/categories.css','royal-scrollbar.css' => 'common/royal-scrollbar.css','catalog-links.css' => 'catalog/catalog-links.css','customer-account.css' => 'customer/customer-account.css'] as $styleFile => $styleFilePath)
<style>{!! file_get_contents(resource_path('css/front/'.$styleFilePath)) !!}</style>
@endforeach
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<style>{!! file_get_contents(resource_path('css/front/customer/customer-chat.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/front/components/royal-preloader.css')) !!}</style>
<script>{!! file_get_contents(resource_path('js/front/components/royal-preloader.js')) !!}</script>
    <link rel="manifest" href="{{ route('front.manifest') }}">
    <meta name="dk-pwa-base" content="{{ rtrim(asset('sw.js'), '/') }}">
    <script>{!! file_get_contents(resource_path('js/front/pwa/pwa-manifest.js')) !!}</script>
    <link rel="apple-touch-icon" href="{{ route('front.identity.icon',['size'=>192,'v'=>\App\Services\Shared\System\StoreIdentity::current()['revision']]) }}">
    <style>{!! file_get_contents(resource_path('css/front/pwa/pwa.css')) !!}</style>
<style>@media(max-width:767.98px){.dk-account-page .dka-dock{grid-template-columns:repeat(6,minmax(0,1fr));gap:2px;padding-inline:5px}.dk-account-page .dka-dock a{min-width:0;font-size:clamp(9px,2.6vw,11px)}.dk-account-page .dka-dock a.is-active .dka-dock-icon{max-width:100%}}</style>
</head>
<body class="front-body dk-account-page {{ $section==='chat' ? 'dk-chat-screen' : '' }}" data-catalog-url="{{ route('front.products') }}" data-cart-state="{{ route('front.cart.state') }}" data-cart-change="{{ route('front.cart.change') }}" data-cart-url="{{ route('front.cart') }}" data-brand-image="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" data-dk-auth="{{ route('front.account') }}">
@include('front.components.royal-preloader')
@php($tabs = ['overview'=>['grid-1x2-fill','نظرة عامة','الرئيسية'],'profile'=>['person','الملف الشخصي','حسابي'],'orders'=>['box-seam','طلباتي','طلباتي'],'favorites'=>['heart','المفضلة','المفضلة'],'chat'=>['chat-dots','المحادثات','الدردشة'],'settings'=>['gear','الإعدادات','الإعدادات']])
@include('front.components.sidebar')
<div class="front-page-shell dka-store-shell" id="frontPageShell">
    <div class="front-sticky-shell dka-store-header" id="frontStickyShell">
        @include('front.components.announcement-bar')
        @include('front.components.header')
    </div>
{{-- Set the existing header offset before the account sidebar is parsed. --}}
<script>{!! file_get_contents(resource_path('js/front/customer/customer-layout-ready.js')) !!}</script>
<div class="dka-shell"><aside class="dka-sidebar" aria-label="حساب العميل"><div class="dka-side-brand"><div class="dka-avatar dka-section-medallion" aria-hidden="true"><i class="bi bi-{{ $tabs[$section][0] }}"></i></div><strong>{{ $tabs[$section][1] }}</strong><small>{{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</small></div><nav>@foreach($tabs as $key=>$tab)<a class="dka-link {{ $section === $key ? 'is-active' : '' }}" href="{{ route('front.customer.panel',['section'=>$key]) }}" @if($section === $key) aria-current="page" @endif title="{{ $tab[1] }}"><i class="bi bi-{{ $tab[0] }}"></i><span>{{ $tab[1] }}</span></a>@endforeach</nav><button type="button" class="dka-logout dka-link" data-dk-logout><i class="bi bi-box-arrow-right"></i><span>تسجيل الخروج</span></button><button class="dka-collapse" type="button" aria-label="طي القائمة" aria-expanded="true"><i class="bi bi-chevron-right"></i></button></aside><main class="dka-main">@yield('content')</main></div>
</div>
<nav class="dka-dock" aria-label="تنقل الحساب">@foreach($tabs as $key=>$tab)<a class="{{ $section === $key ? 'is-active' : '' }}" href="{{ route('front.customer.panel',['section'=>$key]) }}" @if($section === $key) aria-current="page" @endif><span class="dka-dock-icon"><i class="bi bi-{{ $tab[0] }}"></i></span><span>{{ $tab[2] }}</span></a>@endforeach</nav>
@foreach (['header.js' => 'components/header.js','sidebar.js' => 'components/sidebar.js','hero.js' => 'home/hero.js','categories.js' => 'home/categories.js','royal-scrollbar.js' => 'common/royal-scrollbar.js','catalog-links.js' => 'catalog/catalog-links.js','customer-account.js' => 'customer/customer-account.js'] as $scriptFile => $scriptFilePath)
<script>{!! file_get_contents(resource_path('js/front/'.$scriptFilePath)) !!}</script>
@endforeach
    @include('front.components.pwa')
    <script>{!! file_get_contents(resource_path('js/front/pwa/pwa.js')) !!}</script>
@include('front.auth.logout')
</body></html>
