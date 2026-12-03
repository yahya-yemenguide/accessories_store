<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#291910"><title>دار الكردي | الإدارة</title>
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
@foreach (['common/base.css','components/header.css','components/sidebar.css'] as $file)
<style>{!! file_get_contents(resource_path('css/admin/'.$file)) !!}</style>
@endforeach
</head>
<body class="dk-admin" data-store-url="{{ url('/') }}">
<div class="da-overlay" data-close-menu hidden></div>
@include('admin.components.sidebar')
<div class="da-shell" id="daShell">
@include('admin.components.header')
<main class="da-main" id="daMain">@yield('content')</main>
</div>
@foreach (['components/header.js','components/sidebar.js'] as $file)
<script>{!! file_get_contents(resource_path('js/admin/'.$file)) !!}</script>
@endforeach
</body></html>
