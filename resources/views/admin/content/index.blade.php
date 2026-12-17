<style>{!! file_get_contents(resource_path('css/admin/content/content.css')) !!}</style>
<section id="mcPanel" data-api="{{ url('admin/marketing-management') }}" dir="rtl" data-assets="{{ asset('assets/images/front') }}">
 <div class="mc-cards" id="mcCards" aria-label="أقسام إدارة المحتوى"></div>
 <div id="mcInline" hidden><form id="mcForm"><div id="mcBody"></div><p id="mcError" role="alert" hidden></p><footer class="mc-savebar"><button type="button" id="mcCancel"><i class="bi bi-arrow-counterclockwise"></i> تراجع</button><button class="mc-gold" type="submit"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button></footer></form></div>
 <div id="mcToast" role="status" hidden></div>
</section>
<script>{!! file_get_contents(resource_path('js/admin/content/content.js')) !!}</script>

