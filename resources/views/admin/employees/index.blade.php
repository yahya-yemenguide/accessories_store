<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@23.0.4/build/css/intlTelInput.css">
<style>{!! file_get_contents(resource_path('css/admin/employees/employees.css')) !!}
#epDialog .ep-phone-wrap input[name="phone"]::placeholder{font-weight:400!important;font-size:.88em!important;color:currentColor!important;opacity:.48!important}
</style>
<section id="epPanel" class="cu-panel ep-panel" hidden aria-label="الموظفون">
<div id="epMetrics" class="cu-metrics" aria-label="إحصائيات الموظفين"></div>
<div class="cu-toolbar ep-toolbar"><label class="cu-search"><i class="bi bi-search"></i><input id="epSearch" type="search" placeholder="بحث بالاسم أو الرقم أو البريد" aria-label="بحث عن موظف"></label><select id="epRole" aria-label="الدور الوظيفي"></select><select id="epStatus" aria-label="حالة الموظف"><option value="all">كل الحالات</option><option value="active">نشط</option><option value="suspended">موقوف</option></select><button type="button" id="epAdd" class="cu-gold"><i class="bi bi-person-plus-fill"></i> إضافة موظف</button></div>
<div id="epCards" class="cu-cards" tabindex="0" aria-label="بطاقات الموظفين"></div>
<div id="epRail" class="cu-rail" hidden><button id="epPrev" type="button" aria-label="السابق"><i class="bi bi-chevron-right"></i></button><div class="cu-track"><input id="epRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين الموظفين"><span class="cu-track-line"><span id="epGem">✦</span></span></div><button id="epNext" type="button" aria-label="التالي"><i class="bi bi-chevron-left"></i></button><span id="epPosition"></span></div>
<div id="epMenu" class="cu-menu" hidden></div><div id="epToast" class="cu-toast" role="status" hidden></div>
<dialog id="epDialog" class="cu-dialog ep-dialog" aria-labelledby="epTitle"><header><span class="cu-medal"><i class="bi bi-person-gear"></i></span><h2 id="epTitle"></h2><button id="epClose" type="button" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div id="epContent" class="cu-fields"></div><footer><button id="epBack" class="cu-secondary" type="button">إغلاق</button><button id="epNextStep" class="cu-gold" type="button" hidden>التالي</button></footer></dialog>
</section>
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@23.0.4/build/js/intlTelInput.min.js"></script>
<script>{!! file_get_contents(resource_path('js/admin/employees/employees.js')) !!}</script>
