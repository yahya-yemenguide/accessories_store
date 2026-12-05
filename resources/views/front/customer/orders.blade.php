<style>{!! file_get_contents(resource_path('css/front/customer/customer-orders.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/front/customer/order-enhancements.css')) !!}</style>
<section class="dko" id="dkOrders" data-logo="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" data-images="{{ asset('assets/images/front/products') }}" data-shop="{{ route('front.products') }}" data-chat="{{ route('front.customer.panel', ['section' => 'chat']) }}">
<div class="dko-tools"><label class="dko-search"><i class="bi bi-search"></i><input type="search" placeholder="ابحثي برقم الطلب" aria-label="البحث برقم الطلب"></label><select aria-label="ترتيب الطلبات"><option value="new">الأحدث أولًا</option><option value="old">الأقدم أولًا</option></select></div>
<div class="dko-preview-tools"><button type="button" id="dkoPreviewToggle" class="dko-preview-toggle"><i class="bi bi-gem"></i> معاينة حالات الطلبات</button><small id="dkoPreviewHint" role="status">عينات منفصلة عن طلباتكِ التجريبية</small></div>
<nav class="dko-filters" aria-label="حالات الطلبات"></nav><p class="dko-count" role="status"></p><div class="dko-list"></div>
<dialog class="dko-dialog"><div class="dko-dialog-top"><button type="button" class="dko-print" hidden aria-label="فتح فاتورة الطلب" title="طباعة الفاتورة"><i class="bi bi-printer-fill" aria-hidden="true"></i></button><h2>تفاصيل الطلب</h2><button type="button" class="dko-close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></div><div class="dko-dialog-body"></div></dialog>
</section>
<template id="dkInvoiceStyles">{!! file_get_contents(resource_path('css/front/customer/customer-invoice.css')) !!}</template>
<script>{!! file_get_contents(resource_path('js/front/customer/order-state.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-invoice.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-orders.js')) !!}</script>
