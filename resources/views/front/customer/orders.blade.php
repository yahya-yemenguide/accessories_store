<style>{!! file_get_contents(resource_path('css/front/customer/customer-orders.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/front/customer/order-enhancements.css')) !!}</style>
<section class="dko" id="dkOrders" data-api="{{ route('front.orders.state') }}" data-base="{{ url('/customer/orders') }}" data-invoice="{{ url('/customer/invoices') }}" data-replacements="{{ route('front.orders.replacements') }}" data-logo="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" data-images="{{ asset('assets/images/front/products') }}" data-shop="{{ route('front.products') }}" data-chat="{{ route('front.customer.panel', ['section' => 'chat']) }}">
<div class="dko-tools"><label class="dko-search"><i class="bi bi-search"></i><input type="search" placeholder="ابحثي برقم الطلب" aria-label="البحث برقم الطلب"></label><select aria-label="ترتيب الطلبات"><option value="new">الأحدث أولًا</option><option value="old">الأقدم أولًا</option></select></div>

<nav class="dko-filters" aria-label="حالات الطلبات"></nav><p class="dko-count" role="status"></p><div class="dko-list"></div><div class="dko-live-pages" style="display:flex;justify-content:center;gap:12px;align-items:center;margin:12px 0"></div>
<dialog class="dko-dialog"><div class="dko-dialog-top"><button type="button" class="dko-print" hidden aria-label="معاينة وطباعة تقرير الطلب" title="معاينة وطباعة تقرير الطلب"><i class="bi bi-printer-fill" aria-hidden="true"></i></button><h2>تفاصيل الطلب</h2><button type="button" class="dko-close" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></div><div class="dko-dialog-body"></div></dialog>
</section>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-orders.js')) !!}</script>

