<style>{!! file_get_contents(resource_path('css/admin/offers/offers.css')) !!}</style>
<section id="ofPanel" data-mk-panel="0" aria-label="العروض والخصومات">
<div id="ofMetrics" class="of-metrics"></div>
<div class="of-toolbar"><label class="of-search"><i class="bi bi-search"></i><input id="ofSearch" type="search" placeholder="اسم العرض أو الكوبون" aria-label="بحث"></label><select id="ofType" aria-label="نوع العرض"></select><select id="ofStatus" aria-label="حالة العرض"></select><button id="ofAdd" hidden class="of-gold" type="button"><i class="bi bi-plus-lg"></i> إنشاء عرض</button></div>
<div id="ofCards" class="of-cards" tabindex="0" aria-label="العروض"></div>
<div id="ofRail" class="of-rail" hidden><button id="ofPrev" type="button" aria-label="السابق"><i class="bi bi-chevron-right"></i></button><div class="of-track"><span class="of-line"><b id="ofGem">✦</b></span><input id="ofRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين العروض"></div><button id="ofNext" type="button" aria-label="التالي"><i class="bi bi-chevron-left"></i></button><span id="ofCount" dir="ltr"></span></div>
<dialog id="ofDialog" class="of-dialog" aria-labelledby="ofTitle"><header><span class="of-medal"><i class="bi bi-gem"></i></span><h2 id="ofTitle"></h2><button id="ofClose" class="of-icon" type="button" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div id="ofBody" class="of-body"></div><footer><button id="ofBack" class="of-secondary" type="button">إغلاق</button><button id="ofNextStep" class="of-gold" type="button" hidden>التالي</button></footer></dialog>
<div id="ofToast" role="status" hidden></div>
</section>
<script>{!! file_get_contents(resource_path('js/admin/offers/offers.js')) !!}</script>

