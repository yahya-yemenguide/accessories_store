<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3b1e13">
    <title>@yield('title', 'YourStore')</title>
    <style>{!! file_get_contents(resource_path('css/front/royal-preloader.css')) !!}</style>
    <script>{!! file_get_contents(resource_path('js/front/royal-preloader.js')) !!}</script>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
    @foreach (['base.css', 'header.css', 'sidebar.css', 'hero.css', 'categories.css', 'royal-scrollbar.css', 'catalog-links.css'] as $styleFile)
        <style data-front-css="{{ $styleFile }}">{!! file_get_contents(resource_path('css/front/' . $styleFile)) !!}</style>
    @endforeach
    @stack('styles')
    <meta name="dk-pwa-base" content="{{ rtrim(asset('sw.js'), '/') }}">
    <script>{!! file_get_contents(resource_path('js/front/pwa-manifest.js')) !!}</script>
    <link rel="apple-touch-icon" href="{{ asset('pwa-icons/icon-192.png') }}">
    <style>{!! file_get_contents(resource_path('css/front/pwa.css')) !!}</style>
</head>
<body class="front-body" data-catalog-url="{{ route('front.products') }}">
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
    @foreach (['header.js', 'sidebar.js', 'hero.js', 'categories.js', 'royal-scrollbar.js'] as $scriptFile)
        <script data-front-js="{{ $scriptFile }}">{!! file_get_contents(resource_path('js/front/' . $scriptFile)) !!}</script>
    @endforeach
    @stack('scripts')
    <script>{!! file_get_contents(resource_path('js/front/catalog-links.js')) !!}</script>
    @include('front.components.pwa')
    <script>{!! file_get_contents(resource_path('js/front/pwa.js')) !!}</script>
</body>
</html>
