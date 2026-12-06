<style>{!! file_get_contents(resource_path('css/admin/audit/audit.css')) !!}</style>
<section id="cuAudit" class="cu-panel au-panel" hidden aria-label="سجل العمليات">
<div id="auMetrics" class="cu-metrics" aria-label="إحصائيات السجل"></div>
<div class="au-controls">
 <label class="cu-search"><i class="bi bi-search"></i><input id="auSearch" type="search" placeholder="بحث بالعملية أو الموظف أو الرقم" aria-label="بحث في السجل"></label>
 <div class="au-filters"><select id="auType" aria-label="نوع العملية"><option value="">كل العمليات</option></select><select id="auResult" aria-label="نتيجة العملية"><option value="">كل النتائج</option><option value="ok">ناجحة</option><option value="fail">فاشلة</option></select><button id="auFilter" type="button" class="cu-secondary" aria-expanded="false" aria-label="تصفية بالتاريخ"><i class="bi bi-calendar3"></i></button><button id="auReset" class="cu-secondary" type="button" aria-label="مسح التصفية"><i class="bi bi-arrow-counterclockwise"></i></button></div>
 <div id="auDates" class="au-dates" hidden><label>من<input id="auFrom" type="date"></label><label>إلى<input id="auTo" type="date"></label></div>
 <p id="auError" class="au-error" role="status" hidden></p>
</div>
<div class="au-source"><button type="button" data-source="live" aria-pressed="true">السجل</button><button type="button" data-source="sample" aria-pressed="false">أمثلة</button></div>
<div class="cu-cards au-list" id="auList" tabindex="0" aria-label="العمليات"></div>
<div id="auRail" class="cu-rail" hidden><button type="button" id="auPrev" aria-label="السابق"><i class="bi bi-chevron-right"></i></button><div class="cu-track"><input id="auRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين العمليات"><span class="cu-track-line"><span id="auGem">✦</span></span></div><button type="button" id="auNext" aria-label="التالي"><i class="bi bi-chevron-left"></i></button><span id="auCount" dir="ltr"></span></div>
<dialog id="auDialog" class="cu-dialog au-dialog" aria-labelledby="auTitle"><header><span class="cu-medal"><i class="bi bi-clipboard-data"></i></span><h2 id="auTitle">تفاصيل العملية</h2><button type="button" id="auClose" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div id="auDetail" class="cu-fields au-detail"></div><footer><button type="button" id="auDone" class="cu-gold">إغلاق</button></footer></dialog>
</section>
<script>{!! file_get_contents(resource_path('js/admin/audit/audit.js')) !!}</script>
