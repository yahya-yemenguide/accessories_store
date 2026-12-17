<style>{!! file_get_contents(resource_path('css/admin/advertisements/advertisements.css')) !!}</style>
<section id="adPanel" data-mk-panel="1" hidden aria-label="الإعلانات">
<details class="as-card" id="adStrip" open>
<summary><span class="as-medal"><i class="bi bi-megaphone-fill"></i></span><span class="as-title">الشريط الإعلاني المتحرك<small id="asSummary"></small></span><i class="bi bi-chevron-down as-chevron"></i></summary>
<form id="asForm"><div class="as-preview" aria-label="معاينة الشريط"><div id="asTicker" class="as-ticker"></div></div>
<div class="as-controls"><label class="as-toggle"><input id="asVisible" type="checkbox" role="switch"><span class="as-switch"></span><b>إظهار الشريط</b></label><label class="as-speed">مدة الدورة (ثانية)<input id="asSpeed" type="number" min="5" max="90" required></label></div>
<div id="asItems" class="as-items"></div><div class="as-footer"><button type="button" id="asAdd" class="as-add"><i class="bi bi-plus-lg"></i> إضافة عبارة</button><span id="asStatus" role="status"></span><button type="submit" class="of-gold"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button></div></form></details>
<div id="adMetrics" class="of-metrics"></div>
<div class="of-toolbar ad-toolbar"><label class="of-search"><i class="bi bi-search"></i><input id="adSearch" type="search" placeholder="بحث باسم الإعلان" aria-label="بحث"></label><select id="adStatus" aria-label="حالة الإعلان"><option value="">كل الحالات</option><option value="active">نشط</option><option value="scheduled">مجدول</option><option value="paused">موقوف</option><option value="expired">منتهي</option></select><button id="adAdd" hidden class="of-gold" type="button"><i class="bi bi-plus-lg"></i> إنشاء إعلان</button></div>
<div id="adCards" class="of-cards" tabindex="0" aria-label="الإعلانات"></div>
<div id="adRail" class="of-rail" hidden><button id="adPrev" aria-label="السابق"><i class="bi bi-chevron-right"></i></button><div class="of-track"><span class="of-line"><b id="adGem">✦</b></span><input id="adRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين الإعلانات"></div><button id="adNext" aria-label="التالي"><i class="bi bi-chevron-left"></i></button><span id="adCount" dir="ltr"></span></div>
<dialog id="adDialog" class="of-dialog ad-dialog" aria-labelledby="adTitle"><header><span class="of-medal"><i class="bi bi-megaphone-fill"></i></span><h2 id="adTitle"></h2><button id="adClose" class="of-icon" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div id="adBody" class="of-body"></div><footer><button id="adCancel" class="of-secondary">إغلاق</button><button id="adSave" class="of-gold" hidden>حفظ الإعلان</button></footer></dialog>
<div id="adToast" role="status" hidden></div>
</section>
<script>{!! file_get_contents(resource_path('js/admin/advertisements/advertisements.js')) !!}</script>

<script>{!! file_get_contents(resource_path('js/admin/advertisements/strip.js')) !!}</script>

