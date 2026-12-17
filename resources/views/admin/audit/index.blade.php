<style>{!! file_get_contents(resource_path('css/admin/audit/audit.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/admin/audit/grouped.css')) !!}</style>
<section id="cuAudit" class="cu-panel au-panel" hidden aria-label="سجل العمليات" dir="rtl">
 <div id="auMetrics" class="cu-metrics" aria-label="إحصائيات السجل"></div>
 <section class="au-users-section" aria-label="المستخدمون">
  <div class="au-section-head"><h2>المستخدمون</h2><small id="auUsersTotal" aria-live="polite"></small></div>
  <div class="au-user-tools">
   <label class="cu-search"><i class="bi bi-search" aria-hidden="true"></i><input id="auUserSearch" type="search" placeholder="ابحث عن مستخدم..." aria-label="بحث عن مستخدم"></label>
   <select id="auUserKind" aria-label="نوع الحساب"><option value="">كل الحسابات</option><option value="admin">الأدمن</option><option value="employee">الموظفون</option><option value="customer">العميلات</option></select>
  </div>
  <div class="cu-cards au-users" id="auUsers" tabindex="0" aria-label="حسابات المستخدمين"></div>
  <div id="auUsersRail" class="cu-rail au-users-rail" hidden><button type="button" id="auUsersPrev" aria-label="المستخدم السابق"><i class="bi bi-chevron-right" aria-hidden="true"></i></button><div class="cu-track"><input id="auUsersRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين المستخدمين"><span class="cu-track-line"><span id="auUsersGem">✦</span></span></div><button type="button" id="auUsersNext" aria-label="المستخدم التالي"><i class="bi bi-chevron-left" aria-hidden="true"></i></button><span id="auUsersCount" dir="ltr"></span></div>
  <button id="auUnknown" class="au-unknown cu-secondary" type="button" hidden aria-pressed="false"><i class="bi bi-person-x" aria-hidden="true"></i><span>عمليات بلا حساب محدد</span><b id="auUnknownCount"></b></button>
 </section>
 <section id="auHistory" class="au-history" hidden aria-label="سجل المستخدم">
  <header class="au-history-head">
   <span class="cu-medal"><i id="auSelectedIcon" class="bi bi-person" aria-hidden="true"></i></span>
   <div class="au-selected-copy"><h2 id="auSelectedName"></h2><small id="auSelectedMeta"></small></div>
   <button id="auHistoryClose" class="cu-secondary au-history-close" type="button" aria-label="إغلاق سجل المستخدم"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
  </header>
  <div class="au-controls">
   <label class="cu-search"><i class="bi bi-search" aria-hidden="true"></i><input id="auSearch" type="search" placeholder="بحث بالعملية أو الرقم..." aria-label="بحث في عمليات المستخدم"></label>
   <div class="au-filters"><select id="auType" aria-label="نوع العملية"><option value="">كل العمليات</option></select><select id="auResult" aria-label="نتيجة العملية"><option value="">كل النتائج</option><option value="ok">ناجحة</option><option value="fail">غير ناجحة</option></select><button id="auFilter" type="button" class="cu-secondary" aria-expanded="false" aria-label="تصفية بالتاريخ"><i class="bi bi-calendar3" aria-hidden="true"></i></button><button id="auReset" type="button" class="cu-secondary" aria-label="مسح التصفية"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button></div>
   <div id="auDates" class="au-dates" hidden><label>من<input id="auFrom" type="date"></label><label>إلى<input id="auTo" type="date"></label></div>
   <p id="auError" class="au-error" role="status" hidden></p>
  </div>
  <div class="au-history-table">
   <div class="au-table-head" aria-hidden="true"><span>العملية</span><span>النتيجة</span><span>التاريخ</span><span>التفاصيل</span></div>
   <div id="auList" class="au-history-list" role="list" aria-label="عمليات المستخدم" aria-live="polite"></div>
  </div>
  <div id="auHistoryPaging" class="au-history-paging" hidden>
   <button type="button" class="cu-gold" id="auPrev" aria-label="صفحة العمليات السابقة"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
   <span id="auHistoryCount" aria-live="polite"></span>
   <button type="button" class="cu-gold" id="auNext" aria-label="صفحة العمليات التالية"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
  </div>
 </section>
 <dialog id="auDialog" class="cu-dialog au-dialog" aria-labelledby="auTitle"><header><span class="cu-medal"><i class="bi bi-clipboard-data" aria-hidden="true"></i></span><h2 id="auTitle">تفاصيل العملية</h2><button type="button" id="auClose" aria-label="إغلاق"><i class="bi bi-x-lg" aria-hidden="true"></i></button></header><div id="auDetail" class="cu-fields au-detail"></div><footer><button type="button" id="auDone" class="cu-gold">إغلاق</button></footer></dialog>
</section>
<script>{!! file_get_contents(resource_path('js/admin/audit/audit.js')) !!}</script>
