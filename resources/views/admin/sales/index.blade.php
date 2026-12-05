<style>{!! file_get_contents(resource_path('css/admin/sales/sales.css')) !!}</style>
<div id="dkSales" class="dk-sales" dir="rtl" data-logo="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" data-images="{{ asset('assets/images/front/products') }}" data-chat="{{ route('admin.preview',['section'=>'engagement']) }}">
@include('admin.components.section-portal', ['portalTitle'=>'المبيعات والطلبات','portalIcon'=>'bag-check-fill','portalItems'=>[['cart-check-fill','الطلبات',''],['wallet2','المدفوعات',''],['arrow-repeat','المرتجعات والاستبدال',''],['graph-up-arrow','التقارير والتحليلات','']]])
<div id="slBody" class="sl-body">
 <div class="sl-metrics" id="slMetrics"></div>
 <div class="sl-toolbar" id="slToolbar"><label class="sl-search"><i class="bi bi-search"></i><input id="slSearch" type="search" aria-label="بحث" placeholder="رقم الطلب أو اسم العميلة"></label><select id="slStatus" aria-label="الحالة"></select><select id="slMethod" aria-label="النوع"></select></div>
 <section id="slReports" hidden>
 <div class="sl-report-filter"><div class="sl-period" id="slPeriod"><button type="button" data-period="1">اليوم</button><button type="button" data-period="7">الأسبوع</button><button type="button" data-period="30" class="is-active">الشهر</button><button type="button" data-period="365">السنة</button><button type="button" id="slCustom">فترة مخصصة</button></div><div class="sl-report-dates" id="slDates" hidden><label>من <input type="date" id="slFrom"></label><label>إلى <input type="date" id="slTo"></label><button type="button" id="slApply" class="sl-gold">عرض</button></div><div class="sl-report-range" id="slRange" role="status"></div></div>
 <p class="sl-report-note">المؤشرات بحسب تاريخ إنشاء الطلب وحالته الحالية. الربح الإجمالي تقديري قبل مصاريف التشغيل والتوصيل وفروق تكلفة الاستبدال. بيانات معاينة فقط.</p>
 </section>
 <div class="sl-heading"><div><h2 id="slTitle">الطلبات</h2><small id="slCount"></small></div><button id="slAdd" class="sl-gold" type="button" hidden><i class="bi bi-plus-lg"></i> تسجيل مرتجع أو استبدال</button><button id="slPrint" class="sl-gold" type="button" hidden><i class="bi bi-printer"></i> طباعة التقرير</button></div>
 <div id="slCards" class="sl-cards" aria-label="الطلبات" tabindex="0"></div>
 <div id="slOrderNav" class="sl-order-nav" hidden><button type="button" id="slPrev" aria-label="الطلب السابق"><i class="bi bi-chevron-right"></i></button><div class="sl-order-rail"><input id="slRail" type="range" min="0" max="1000" value="0" aria-label="التنقل بين الطلبات"><span class="sl-rail-line" aria-hidden="true"><span id="slRailGem">✦</span></span></div><button type="button" id="slNext" aria-label="الطلب التالي"><i class="bi bi-chevron-left"></i></button><span id="slPosition" class="sl-position" aria-live="polite"></span></div>

 <p class="sl-note" id="slDemoNote">بيانات تجريبية مستقلة للمعاينة — لا توجد طلبات أو تحويلات حقيقية.</p>
</div>
<dialog id="slDialog" class="sl-dialog" aria-labelledby="slDialogTitle"><form id="slForm"><header><span class="sl-dialog-icon"><i class="bi bi-gem"></i></span><h2 id="slDialogTitle"></h2><button type="button" id="slClose" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div class="sl-dialog-body" id="slFields"></div><p id="slError" role="alert" hidden></p><footer><button type="button" id="slCancel" class="sl-secondary">إغلاق</button><button type="submit" id="slSave" class="sl-gold">حفظ</button></footer></form></dialog>
<div id="slMenu" class="sl-menu" hidden></div><div id="slToast" class="sl-toast" role="status" hidden></div>
</div>
<script src="{{ asset('assets/vendor/echarts/echarts.min.js') }}"></script>
<template id="dkInvoiceStyles">{!! file_get_contents(resource_path('css/front/customer/customer-invoice.css')) !!}</template>
<script>{!! file_get_contents(resource_path('js/front/customer/order-state.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-invoice.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/admin/sales/sales.js')) !!}</script>
