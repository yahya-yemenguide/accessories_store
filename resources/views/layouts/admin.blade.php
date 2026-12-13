<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#291910"><title>دار الكردي | الإدارة</title>
<style>{!! file_get_contents(resource_path('css/front/components/royal-preloader.css')) !!}</style>
<script>{!! file_get_contents(resource_path('js/admin/common/royal-preloader.js')) !!}</script>
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
@foreach (['common/base.css','components/header.css','components/sidebar.css','common/admin-state.css'] as $file)
<style>{!! file_get_contents(resource_path('css/admin/'.$file)) !!}</style>
@endforeach
<style data-dk-shared-scrollbar>{!! file_get_contents(resource_path('css/front/common/royal-scrollbar.css')) !!}</style>
<script>window.DKAdminOwner = "{{ hash('sha256', 'admin|'.session()->getId().'|'.(auth()->id() ?? 'guest')) }}";</script>
<script>{!! file_get_contents(resource_path('js/admin/common/admin-vault.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/admin/common/admin-state.js')) !!}</script>
</head>
<body class="dk-admin" data-store-url="{{ url('/') }}">
@include('admin.components.royal-preloader')
<script><?php echo (require resource_path('views/admin/components/stage2-scripts.php'))->source('js/admin/components/sidebar.js'); ?></script>
<div class="da-overlay" data-close-menu hidden></div>
@include('admin.components.sidebar')
<div class="da-shell" id="daShell">
<?php ob_start(); ?>
@include('admin.components.header')
<?php echo (require resource_path('views/admin/components/stage2-scripts.php'))->html(ob_get_clean()); ?>
<main class="da-main" id="daMain"><?php echo (require resource_path('views/admin/components/stage2-scripts.php'))->html($__env->yieldContent('content')); ?></main>
</div>
@foreach (['components/header.js'] as $file)
<script>{!! file_get_contents(resource_path('js/admin/'.$file)) !!}</script>
@endforeach
<script data-dk-shared-scrollbar>{!! file_get_contents(resource_path('js/front/common/royal-scrollbar.js')) !!}</script>
</body></html>
