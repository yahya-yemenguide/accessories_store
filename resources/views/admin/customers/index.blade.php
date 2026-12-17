@php
$managementPermissions=app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user());
$managementTabs=array_filter(['customers'=>['people','العميلات'],'employees'=>['person-gear','الموظفون'],'roles'=>['shield-check','الأدوار والصلاحيات'],'audit'=>['clipboard-data','سجل العمليات']],fn($item,$key)=>in_array(($key==='audit'?'audit':$key).'.view',$managementPermissions,true),ARRAY_FILTER_USE_BOTH);
@endphp
<style>{!! file_get_contents(resource_path('css/admin/customers/customers.css')) !!}</style>
<div id="dkCustomers" dir="rtl" data-api="{{ url('/admin/user-management') }}" data-tabs="{{ implode(',',array_keys($managementTabs)) }}" data-sales="{{ \App\Services\Admin\Auth\AdminAccess::canSeeSection('sales',$managementPermissions) ? route('admin.preview',['section'=>'sales']) : '' }}" data-chat="{{ \App\Services\Admin\Auth\AdminAccess::canSeeSection('engagement',$managementPermissions) ? route('admin.preview',['section'=>'engagement']) : '' }}">
@include('admin.components.section-portal',['portalTitle'=>'إدارة المستخدمين','portalIcon'=>'people-fill','portalItems'=>array_values($managementTabs)])
<div data-user-management id="cuBody">
<script>{!! file_get_contents(resource_path('js/admin/accounts/live-api.js')) !!}</script>
@if(isset($managementTabs['customers']))
<section id="cuPanel" class="cu-panel" data-user-panel="0">
<div id="cuMetrics" class="cu-metrics" aria-label="إحصائيات العميلات"></div>
<div class="cu-toolbar"><label class="cu-search"><i class="bi bi-search"></i><input id="cuSearch" type="search" placeholder="بحث بالاسم أو الهاتف أو البريد" aria-label="بحث عن عميلة"></label><select id="cuStatus" aria-label="حالة الحساب"><option value="all">كل الحالات</option><option value="active">نشطة</option><option value="disabled">موقوفة</option></select><select id="cuSort" aria-label="ترتيب العميلات"><option value="new">الأحدث تسجيلًا</option><option value="orders">الأكثر طلبًا</option><option value="spend">الأكثر شراءً</option><option value="name">الاسم</option></select></div>
<div id="cuCards" class="cu-cards" tabindex="0" aria-label="حسابات العميلات"></div>
<div id="cuRail" class="cu-rail" hidden><button id="cuPrev" type="button" aria-label="السابق"><i class="bi bi-chevron-right"></i></button><div class="cu-track"><input id="cuRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين العميلات"><span class="cu-track-line"><span id="cuGem">✦</span></span></div><button id="cuNext" type="button" aria-label="التالي"><i class="bi bi-chevron-left"></i></button><span id="cuPosition"></span></div>
<dialog id="cuDialog" class="cu-dialog" aria-labelledby="cuDialogTitle"><header><span class="cu-medal"><i class="bi bi-gem"></i></span><h2 id="cuDialogTitle"></h2><button id="cuClose" type="button" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div id="cuFields" class="cu-fields"></div><footer><button id="cuCancel" class="cu-secondary" type="button">إغلاق</button><button id="cuConfirm" class="cu-gold" type="button" hidden>تأكيد</button></footer></dialog>
<div id="cuMenu" class="cu-menu" hidden></div><div id="cuToast" class="cu-toast" role="status" hidden></div>
</section>
@endif
@if(isset($managementTabs['roles']))@include('admin.roles.index')@endif
@if(isset($managementTabs['employees']))@include('admin.employees.index')@endif
@if(isset($managementTabs['audit']))@include('admin.audit.index')@endif
</div></div>
@if(isset($managementTabs['customers']))<script>{!! file_get_contents(resource_path('js/admin/customers/customers.js')) !!}</script>@endif
<script>{!! file_get_contents(resource_path('js/admin/accounts/live-tabs.js')) !!}</script>
