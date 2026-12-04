<style>{!! file_get_contents(resource_path('css/admin/store/store.css')) !!}</style>
<div id="dkStore" class="dk-store" dir="rtl">
@include('admin.components.section-portal', ['portalTitle'=>'إدارة المتجر','portalIcon'=>'gem','portalItems'=>[['grid-fill','الأقسام',''],['gem','المنتجات',''],['boxes','المخزون','']]])
<div id="dkStoreBody" class="ds-body">
  <div class="ds-heading"><h2 id="dsTitle">الأقسام</h2><button class="ds-primary" id="dsAdd" type="button"><i class="bi bi-plus-lg"></i> إضافة قسم</button></div>
  <div class="ds-metrics" id="dsMetrics"></div>
  <div class="ds-toolbar"><label class="ds-search"><i class="bi bi-search"></i><input id="dsSearch" type="search" placeholder="بحث بالاسم أو الرمز" aria-label="بحث"></label><select id="dsCategory" aria-label="القسم"></select><select id="dsFilter" aria-label="الحالة"></select></div>
  <div id="dsRows" class="ds-rows" aria-live="polite"></div>
  <section id="dsHistory" class="ds-history" hidden><h3><i class="bi bi-clock-history"></i> سجل حركة المخزون</h3><div id="dsHistoryRows"></div></section>
</div>
<dialog id="dsDialog" class="ds-dialog"><form id="dsForm"><header class="ds-editor-head"><span class="ds-editor-emblem"><i class="bi bi-gem"></i></span><h2 id="dsDialogTitle"></h2><button type="button" class="ds-icon-btn" id="dsClose" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div class="ds-editor-scroll"><div id="dsFields"></div><p id="dsFormError" role="alert" hidden></p></div><footer class="ds-editor-footer"><button type="button" class="ds-cancel" id="dsCancel">إلغاء</button><button type="submit" class="ds-primary ds-save"><i class="bi bi-check2"></i> حفظ</button></footer></form></dialog>
<div id="dsToast" class="ds-toast" role="status" hidden></div>
</div>
<script>{!! file_get_contents(resource_path('js/admin/store/store.js')) !!}</script>
