<style>{!! file_get_contents(resource_path('css/admin/system/system.css')) !!}</style>
<div id="dkSystem" dir="rtl" data-assets="{{ asset('assets/images/front') }}">
@include('admin.components.section-portal',['portalTitle'=>'إدارة النظام','portalIcon'=>'shield-check','portalItems'=>[['gear','المنصة'],['wallet2','المالية'],['truck','التوصيل والاستلام'],['bell','الإشعارات'],['database','النسخ والاستعادة']]])
<section data-system-panel="0" class="ds-platform">
<details class="ds-identity-fold">
<summary><span class="ds-identity-medal"><i class="bi bi-gem"></i></span><strong>هوية المنصة</strong><i class="bi bi-chevron-down ds-identity-arrow" aria-hidden="true"></i></summary>
<form id="dsForm">
<header class="ds-portrait"><div class="ds-orbit"><img id="dsBrand" alt="شعار المنصة"></div><h2 id="dsTitle">دار الكردي للإكسسوارات</h2><span class="ds-rule"><b></b></span></header>
<div class="ds-fields"><label class="ds-name">اسم المنصة<input id="dsName" required maxlength="100" autocomplete="organization"></label>
<div class="ds-images">
<article class="ds-image"><div class="ds-preview"><img id="dsLogo" alt="شعار المنصة"></div><div><h3>شعار المنصة</h3><label class="ds-upload"><i class="bi bi-image"></i> تغيير الشعار<input id="dsLogoInput" type="file" accept="image/png,image/jpeg,image/webp"></label></div></article>
<article class="ds-image"><div class="ds-preview ds-icon-preview"><img id="dsIcon" alt="أيقونة المتصفح"></div><div><h3>أيقونة المتصفح</h3><label class="ds-upload"><i class="bi bi-image"></i> تغيير الأيقونة<input id="dsIconInput" type="file" accept="image/png,image/jpeg,image/webp"></label></div></article>
</div></div><footer class="ds-footer"><span id="dsStatus" role="status"></span><button class="ds-gold" type="submit"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button></footer>
</form></details>
@include('admin.content.index')
@include('admin.system.pages')
</section>
@include('admin.system.financial')
@include('admin.system.delivery')
@include('admin.system.notifications')
@include('admin.system.backup')
</div>
<script>{!! file_get_contents(resource_path('js/admin/system/system.js')) !!}</script>
