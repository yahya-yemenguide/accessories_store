<style>{!! file_get_contents(resource_path('css/admin/system/system.css')) !!}</style>
@php($sysPerm=app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user()))
<div id="dkSystem" dir="rtl" data-perms="{{ implode(',',$sysPerm) }}"  data-assets="{{ asset('assets/images/front') }}">
@include('admin.components.section-portal',['portalTitle'=>'إدارة النظام','portalIcon'=>'shield-check','portalItems'=>[['gear','المنصة'],['wallet2','المالية'],['truck','التوصيل والاستلام'],['bell','الإشعارات'],['database','النسخ والاستعادة']]])
<section data-system-panel="0" class="ds-platform">
@if(in_array('settings.view',$sysPerm,true))
<details class="ds-identity-fold">
<summary><span class="ds-identity-medal"><i class="bi bi-gem"></i></span><strong>هوية المنصة</strong><i class="bi bi-chevron-down ds-identity-arrow" aria-hidden="true"></i></summary>
<form id="dsForm">
<header class="ds-portrait"><div class="ds-orbit"><img id="dsBrand" alt="شعار المنصة"></div><h2 id="dsTitle">{{ \App\Services\Shared\System\StoreIdentity::current()['full_name'] }}</h2><span class="ds-rule"><b></b></span></header>
<div class="ds-fields"><label class="ds-name">اسم المنصة<input id="dsName" required maxlength="100" autocomplete="organization"></label>
<label class="ds-name">الاسم الفرعي<input id="dsSubtitle" maxlength="100"></label>
<label class="ds-name">العبارة التعريفية<input id="dsTagline" maxlength="150"></label>
<div class="ds-images">
<article class="ds-image"><div class="ds-preview"><img id="dsLogo" alt="شعار المنصة"></div><div><h3>شعار المنصة</h3><label class="ds-upload"><i class="bi bi-image"></i> تغيير الشعار<input id="dsLogoInput" type="file" accept="image/png,image/jpeg,image/webp"></label></div></article>
<article class="ds-image"><div class="ds-preview ds-icon-preview"><img id="dsIcon" alt="أيقونة المتصفح"></div><div><h3>أيقونة المتصفح</h3><label class="ds-upload"><i class="bi bi-image"></i> تغيير الأيقونة<input id="dsIconInput" type="file" accept="image/png,image/jpeg,image/webp"></label></div></article>
</div></div><footer class="ds-footer"><span id="dsStatus" role="status"></span><button class="ds-gold" type="submit"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button></footer>
</form></details>
@endif
@if(in_array('content.view',$sysPerm,true)) @include('admin.content.index') @endif
@if(in_array('pages.view',$sysPerm,true)) @include('admin.system.pages') @endif
</section>
@if(in_array('financial_settings.view',$sysPerm,true)) @include('admin.system.financial') @endif
@if(in_array('delivery.view',$sysPerm,true)) @include('admin.system.delivery') @endif
@if(in_array('notifications.view',$sysPerm,true)) @include('admin.system.notifications') @endif
@if(in_array('backups.view',$sysPerm,true)) @include('admin.system.backup') @endif
</div>
<script>{!! file_get_contents(resource_path('js/admin/system/system.js')) !!}</script>
