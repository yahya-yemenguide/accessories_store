<style>{!! file_get_contents(resource_path('css/admin/roles/roles.css')) !!}</style>
<section id="rpPanel" class="cu-panel rp-panel" hidden aria-label="الأدوار والصلاحيات">
    <div id="rpMetrics" class="cu-metrics" aria-label="إحصائيات الأدوار"></div>
    <div class="cu-toolbar rp-toolbar">
        <label class="cu-search"><i class="bi bi-search" aria-hidden="true"></i><input id="rpSearch" type="search" placeholder="بحث باسم الدور" aria-label="بحث باسم الدور"></label>
        <select id="rpStatus" aria-label="حالة الدور"><option value="all">كل الحالات</option><option value="active">نشطة</option><option value="inactive">موقوفة</option></select>
        <button id="rpAdd" class="cu-gold" type="button"><i class="bi bi-shield-plus" aria-hidden="true"></i> إنشاء دور</button>
    </div>
    <div id="rpCards" class="cu-cards" tabindex="0" aria-label="بطاقات الأدوار"></div>
    <div id="rpRail" class="cu-rail" hidden>
        <button id="rpPrev" type="button" aria-label="السابق"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
        <div class="cu-track"><input id="rpRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين الأدوار"><span class="cu-track-line"><span id="rpGem">✦</span></span></div>
        <button id="rpNext" type="button" aria-label="التالي"><i class="bi bi-chevron-left" aria-hidden="true"></i></button><span id="rpPosition" dir="ltr" aria-live="off"></span>
    </div>
    <div id="rpMenu" class="cu-menu" hidden></div>
    <div id="rpToast" class="cu-toast" role="status" hidden></div>
    <dialog id="rpDialog" class="cu-dialog rp-dialog" aria-labelledby="rpTitle">
        <header><span class="cu-medal"><i class="bi bi-shield-check" aria-hidden="true"></i></span><h2 id="rpTitle"></h2><button id="rpClose" type="button" aria-label="إغلاق"><i class="bi bi-x-lg" aria-hidden="true"></i></button></header>
        <div id="rpContent" class="cu-fields rp-content"></div>
        <footer><button id="rpCancel" class="cu-secondary" type="button">إغلاق</button><button id="rpConfirm" class="cu-gold" type="button" hidden>حفظ الدور</button></footer>
    </dialog>
</section>
<script>{!! file_get_contents(resource_path('js/admin/roles/roles.js')) !!}</script>
