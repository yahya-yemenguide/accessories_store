<style>{!! file_get_contents(resource_path('css/front/customer-settings.css')) !!}</style>
<section class="dks" id="dkSettings" aria-label="الإعدادات">
@php($groups = ['appearance'=>['sun','المظهر والتخصيص'],'region'=>['globe2','اللغة والمنطقة والعملة'],'security'=>['shield-lock','الحساب والأمان'],'notifications'=>['bell','الإشعارات'],'privacy'=>['lock','الخصوصية والبيانات'],'help'=>['headset','المساعدة والدعم'],'logout'=>['box-arrow-right','تسجيل الخروج']])
<header class="dks-heading"><span class="dks-jewel"><i class="bi bi-gear" aria-hidden="true"></i></span><h1>الإعدادات</h1></header>
<div class="dks-layout">
<nav class="dks-nav" aria-label="أقسام الإعدادات">
@foreach($groups as $key=>$group)
<button type="button" data-section="{{ $key }}"><span class="dks-icon"><i class="bi bi-{{ $group[0] }}" aria-hidden="true"></i></span><span>{{ $group[1] }}</span><i class="bi bi-chevron-left dks-chevron" aria-hidden="true"></i></button>
@endforeach
</nav>
<div class="dks-content" tabindex="-1">
@foreach($groups as $key=>$group)
@if($key !== 'logout')
<section class="dks-pane" data-pane="{{ $key }}" hidden><header class="dks-pane-head"><button type="button" class="dks-back" aria-label="العودة إلى الإعدادات"><i class="bi bi-arrow-right"></i></button><h2>{{ $group[1] }}</h2></header>@include('front.customer.settings.'.$key)</section>
@endif
@endforeach
</div>
</div>
<dialog class="dks-dialog" aria-labelledby="dksDialogTitle"><header><h2 id="dksDialogTitle"></h2><button type="button" data-close aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div class="dks-dialog-body"></div></dialog>
<div class="dks-toast" role="status" aria-live="polite" hidden></div>
</section>
<script>{!! file_get_contents(resource_path('js/front/customer-settings.js')) !!}</script>
