<style>{!! file_get_contents(resource_path('css/admin/common/accounts.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/admin/customers/customers.css')) !!}</style>
<div id="dkCustomers" dir="rtl" data-sales="{{ route('admin.preview',['section'=>'sales']) }}" data-chat="{{ route('admin.preview',['section'=>'engagement']) }}">
@include('admin.components.section-portal',['portalTitle'=>'إدارة المستخدمين','portalIcon'=>'people-fill','portalItems'=>[['people','العميلات'],['person-gear','الموظفون'],['shield-check','الأدوار والصلاحيات'],['clipboard-data','سجل العمليات']]])
<div data-user-management id="cuBody">
<section id="cuPanel" class="cu-panel" data-user-panel="0">
<div id="cuMetrics" class="cu-metrics" aria-label="إحصائيات العميلات"></div>
<div class="cu-toolbar"><label class="cu-search"><i class="bi bi-search"></i><input id="cuSearch" type="search" placeholder="بحث بالاسم أو الهاتف أو البريد" aria-label="بحث عن عميلة"></label><select id="cuStatus" aria-label="حالة الحساب"><option value="all">كل الحالات</option><option value="active">نشطة</option><option value="disabled">موقوفة</option></select><select id="cuSort" aria-label="ترتيب العميلات"><option value="new">الأحدث تسجيلًا</option><option value="orders">الأكثر طلبًا</option><option value="spend">الأكثر شراءً</option><option value="name">الاسم</option></select></div>
<div id="cuCards" class="cu-cards" tabindex="0" aria-label="حسابات العميلات"></div>
<div id="cuRail" class="cu-rail" hidden><button id="cuPrev" type="button" aria-label="السابق"><i class="bi bi-chevron-right"></i></button><div class="cu-track"><input id="cuRange" type="range" min="0" max="1000" value="0" aria-label="التنقل بين العميلات"><span class="cu-track-line"><span id="cuGem">✦</span></span></div><button id="cuNext" type="button" aria-label="التالي"><i class="bi bi-chevron-left"></i></button><span id="cuPosition"></span></div>
<dialog id="cuDialog" class="cu-dialog" aria-labelledby="cuDialogTitle"><header><span class="cu-medal"><i class="bi bi-gem"></i></span><h2 id="cuDialogTitle"></h2><button id="cuClose" type="button" aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header><div id="cuFields" class="cu-fields"></div><footer><button id="cuCancel" class="cu-secondary" type="button">إغلاق</button><button id="cuConfirm" class="cu-gold" type="button" hidden>تأكيد</button></footer></dialog>
<div id="cuMenu" class="cu-menu" hidden></div><div id="cuToast" class="cu-toast" role="status" hidden></div>
</section>
@include('admin.employees.index')
<section class="dka dka-system" data-accounts data-user-admin hidden>
<div class="dka-panel" data-system-panel="1" hidden><div class="dka-toolbar"><button class="dka-gold" type="button" data-add><i class="bi bi-shield-plus"></i> معاينة تحديد الصلاحيات</button></div><div class="dka-permissions"><div><i class="bi bi-shield-fill-check"></i><strong>المدير العام</strong><span>جميع الصلاحيات — حساب محمي</span></div><div><i class="bi bi-person-gear"></i><strong>أدمن</strong><span>صلاحيات حسب المهام المحددة</span></div></div></div>
<dialog class="dka-dialog"><form data-demo-form><h2>معاينة الحساب الإداري</h2><label>اسم الأدمن<input type="text" placeholder="اسم تجريبي"></label><label>البريد الإلكتروني<input type="email" placeholder="admin@example.com"></label><h3>الصلاحيات</h3><div class="dka-checks">@foreach(['لوحة القيادة','إدارة المتجر','المبيعات والطلبات','إدارة المستخدمين','التسويق والمحتوى','إدارة النظام','الإعدادات'] as $permission)<label><input type="checkbox" {{ $loop->index < 4 ? 'checked' : '' }}> {{ $permission }}</label>@endforeach</div><small class="dka-note">معاينة فقط — لا يتم إنشاء حساب أو حفظ بيانات.</small><button type="button" data-close>إغلاق</button></form></dialog>
</section>

<section id="cuAudit" hidden><div class="cu-empty">لا توجد عمليات</div></section>
</div></div>
<script>{!! file_get_contents(resource_path('js/admin/common/accounts.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/admin/customers/customers.js')) !!}</script>
