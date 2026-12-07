<style>{!! file_get_contents(resource_path('css/admin/content/content.css')) !!}</style>
<section id="mcPanel" data-mk-panel="2" hidden data-assets="{{ asset('assets/images/front') }}">
 <div class="mc-cards" id="mcCards" aria-label="أقسام إدارة المحتوى"></div>
 <dialog id="mcDialog" aria-labelledby="mcTitle"><header><span class="mc-medal"><i class="bi bi-pencil-square"></i></span><h2 id="mcTitle"></h2><button type="button" id="mcClose" aria-label="إغلاق">×</button></header><form id="mcForm"><div id="mcBody"></div><p id="mcError" role="alert" hidden></p><footer><button type="button" id="mcCancel">إلغاء</button><button class="mc-gold" type="submit"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button></footer></form></dialog>
 <div id="mcToast" role="status" hidden></div>
</section>
<script>{!! file_get_contents(resource_path('js/admin/content/content.js')) !!}</script>
