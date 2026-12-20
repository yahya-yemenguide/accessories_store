<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<script>window.DarIdentity = {{ \Illuminate\Support\Js::from(\App\Services\Shared\System\StoreIdentity::current()) }};</script>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ app(\App\Services\Shared\System\StoreIdentity::class)->data()['icon'] }}">
<meta name="dar-live-base" content="{{ url('/') }}">
<script>{!! file_get_contents(resource_path('js/shared/dar-live.js')) !!}</script>
@if(auth()->check() && in_array('chat.view',app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user()),true))
<meta name="dk-chat-activity" content="admin/engagement-live/chat/activity">
<script>{!! file_get_contents(resource_path('js/shared/chat-activity.js')) !!}</script>
@endif
<meta name="theme-color" content="#291910"><title>{{ \App\Services\Shared\System\StoreIdentity::current()['name'] }} | الإدارة</title>
<?php
// Stage 2 is optional: missing additions must not break the original admin layout.
$dk2RequiredPaths = [
    'js/admin/common/admin-state.js',
    'js/admin/common/admin-vault.js',
    'js/admin/common/royal-preloader.js',
    'views/admin/components/royal-preloader.blade.php',
    'views/admin/components/stage2-scripts.php',
    'css/front/components/royal-preloader.css',
];
$dk2Missing = array_values(array_filter($dk2RequiredPaths, static fn ($path) => !is_readable(resource_path($path))));
$dk2Engine = null;
if (!$dk2Missing) {
    try {
        $candidate = require resource_path('views/admin/components/stage2-scripts.php');
        if (is_object($candidate) && is_callable([$candidate, 'source']) && is_callable([$candidate, 'html'])) {
            $dk2Engine = $candidate;
        }
    } catch (\Throwable $e) {
        error_log('Dar AlKurdi Stage 2: '.$e->getMessage());
    }
}
$dk2Enabled = $dk2Engine !== null;
$dk2Original = static function (string $path): string {
    $full = resource_path($path);
    if (!is_readable($full)) return '';
    $content = @file_get_contents($full);
    return is_string($content) ? $content : '';
};
$dk2Source = static function (string $path) use ($dk2Engine, $dk2Original): string {
    if ($dk2Engine !== null) {
        try { return $dk2Engine->source($path); } catch (\Throwable $e) { error_log('Dar AlKurdi Stage 2: '.$e->getMessage()); }
    }
    return $dk2Original($path);
};
$dk2Html = static function (string $html) use ($dk2Engine): string {
    if ($dk2Engine !== null) {
        try { return $dk2Engine->html($html); } catch (\Throwable $e) { error_log('Dar AlKurdi Stage 2: '.$e->getMessage()); }
    }
    return $html;
};
?>
<?php if ($dk2Enabled): ?>
<style><?php echo $dk2Original('css/front/components/royal-preloader.css'); ?></style>
<script><?php echo $dk2Original('js/admin/common/royal-preloader.js'); ?></script>
<?php endif; ?>
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
@foreach (['common/base.css','components/header.css','components/sidebar.css'] as $file)
<style>{!! file_get_contents(resource_path('css/admin/'.$file)) !!}</style>
@endforeach
{{-- Stage 2 CSS has an embedded fallback to avoid a missing-file HTTP 500. --}}
<?php if ($dk2Enabled): ?>
<style><?php $dk2Css = $dk2Original('css/admin/common/admin-state.css'); if ($dk2Css !== '') { echo $dk2Css; } else { echo <<<'DK2_CSS'
/* Only the small administrative operation indicator; original designs unchanged. */
#dkAdminToast{position:fixed;inset-inline-end:18px;bottom:18px;z-index:2147482990;max-width:min(420px,calc(100vw - 36px));background:#382014;color:#fff0cd;border:1px solid #c5984e;border-radius:14px;padding:12px 16px;box-shadow:0 8px 24px #0005;font:inherit;display:flex;align-items:center;gap:9px;direction:rtl}
#dkAdminToast[hidden]{display:none}#dkAdminToast[data-kind="error"]{border-color:#f28787}.dka-ajax-spinner{display:inline-block;width:1em;height:1em;border:2px solid currentColor;border-inline-end-color:transparent;border-radius:50%;animation:dka-ajax-spin .7s linear infinite;vertical-align:middle;margin-inline-start:8px}@keyframes dka-ajax-spin{to{transform:rotate(360deg)}}@media(prefers-reduced-motion:reduce){.dka-ajax-spinner{animation:none}}

/* A native modal is above the fixed overlay; conceal restored modal chrome only during the original intro. */
html.dkri-loading dialog[open]{visibility:hidden!important}html.dkri-loading dialog[open]::backdrop{background:transparent!important;visibility:hidden!important}
DK2_CSS;
} ?></style>
<?php endif; ?>
<style data-dk-shared-scrollbar>{!! file_get_contents(resource_path('css/front/common/royal-scrollbar.css')) !!}</style>
<?php if ($dk2Enabled): ?>
<script>window.DKAdminOwner = "{{ hash('sha256', 'admin|'.session()->getId().'|'.(auth()->id() ?? 'guest')) }}";</script>
<script><?php echo $dk2Original('js/admin/common/admin-vault.js'); ?></script>
<script><?php echo $dk2Original('js/admin/common/admin-state.js'); ?></script>
<?php endif; ?>
</head>
<body class="dk-admin" data-store-url="{{ url('/') }}">
<?php if ($dk2Enabled): ?>
@include('admin.components.royal-preloader')
<?php endif; ?>
<script><?php echo $dk2Source('js/admin/components/sidebar.js'); ?></script>
<div class="da-overlay" data-close-menu hidden></div>
@include('admin.components.sidebar')
<div class="da-shell" id="daShell">
<?php ob_start(); ?>
@include('admin.components.header')
<?php echo $dk2Html(ob_get_clean()); ?>
<main class="da-main" id="daMain">
<?php if (!$dk2Enabled): ?>
<div role="status" dir="rtl" style="margin:10px;padding:12px;border:1px solid #b98a46;background:#fff3d8;color:#5b3019;border-radius:8px">
تعمل لوحة الإدارة بوضعها الأصلي مؤقتًا. لم تكتمل ملفات المرحلة الثانية؛ أعيدي نسخ مجلد resources من حزمة الإصلاح الكاملة.
<?php if ($dk2Missing): ?><small style="display:block;direction:ltr;overflow-wrap:anywhere"><?php echo htmlspecialchars(implode(' | ', $dk2Missing), ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
</div>
<?php endif; ?>
<?php echo $dk2Html($__env->yieldContent('content')); ?>
</main>
</div>
@foreach (['components/header.js'] as $file)
<script>{!! file_get_contents(resource_path('js/admin/'.$file)) !!}</script>
@endforeach
<script data-dk-shared-scrollbar>{!! file_get_contents(resource_path('js/front/common/royal-scrollbar.js')) !!}</script>
@include('front.auth.logout')
</body></html>
