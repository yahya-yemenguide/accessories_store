@extends('layouts.admin')
@section('content')
@if(($section ?? 'dashboard') === 'dashboard')
<style>{!! file_get_contents(resource_path('css/admin/dashboard/dashboard.css')) !!}</style>
@php
$dashboardPerms=app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user());
$dashboardCan=fn($permission)=>in_array($permission,$dashboardPerms,true);
$financialDashboard=$dashboardCan('reports.view');
$ordersDashboard=$dashboardCan('orders.view');
$goalManage=$financialDashboard&&$dashboardCan('settings.view')&&$dashboardCan('settings.manage');
@endphp
<div class="dkd" id="dkDashboard">
  <section class="dkd-welcome">
    <div class="dkd-welcome-art" aria-hidden="true" style="background-image:url('{{ asset('assets/images/admin/dashboard/royal-banner.webp') }}')"></div>
    <div class="dkd-welcome-text"><span class="dkd-kicker">✦ &nbsp; عالم الإدارة الملكية</span><h1>مرحبًا بك في لوحة القيادة</h1><p>{{ \App\Services\Shared\System\StoreIdentity::current()['full_name'] }}</p></div>
    <div class="dkd-welcome-date dkd-royal-clock" role="group" aria-label="توقيت اليمن">
      <span class="dkd-clock-medallion" aria-hidden="true"><span class="dkd-clock-face"><span class="dkd-clock-hand dkd-hour"></span><span class="dkd-clock-hand dkd-minute"></span><span class="dkd-clock-hand dkd-second"></span><b></b></span></span>
      <div class="dkd-clock-copy"><span class="dkd-clock-live"><b></b> توقيت اليمن</span><time id="dkdClock" class="dkd-clock-time" dir="ltr"><span id="dkdClockHours">--</span><span class="dkd-clock-colon">:</span><span id="dkdClockMinutes">--</span><span class="dkd-clock-colon">:</span><span id="dkdClockSeconds" class="dkd-clock-seconds">--</span><small id="dkdClockPeriod"></small></time><time id="dkdDate" class="dkd-clock-date"></time></div>
    </div>
  </section>
  @if(app(\App\Services\Admin\Accounts\AccountManager::class)->owner(auth()->user()))
    @php($backupHealth=app(\App\Services\Admin\System\BackupHealth::class)->state())
    @if($backupHealth['warning'])
      <div role="alert" class="alert alert-warning m-3"><i class="bi bi-exclamation-triangle-fill"></i> {{ $backupHealth['warning'] }} راجعي إعدادات النسخ الاحتياطي.</div>
    @endif
  @endif
  <div class="dkd-toolbar"><div><h2>نظرة عامة على الأداء</h2><span class="dkd-muted">بيانات المتجر الفعلية</span></div><div class="dkd-period" role="group" aria-label="الفترة الزمنية"><button type="button" data-period="day">اليوم</button><button type="button" data-period="week">الأسبوع</button><button type="button" data-period="month" class="is-selected" aria-pressed="true">الشهر</button><button type="button" data-period="year">السنة</button></div></div>
  <section class="dkd-kpis" aria-label="مؤشرات الأداء">
    @foreach ([['orders','الطلبات','0','cart-check-fill',''],['sales','إجمالي المبيعات','0','graph-up-arrow',''],['profit','الربح التقديري','0','coin',''],['customers','العميلات','0','people-fill',''],['products','المنتجات','0','bag-heart-fill',''],['stock','مخزون منخفض','0','boxes','']] as $k)
    @if($dashboardCan(['orders'=>'orders.view','sales'=>'reports.view','profit'=>'reports.view','customers'=>'customers.view','products'=>'products.view','stock'=>'inventory.view'][$k[0]]))
    <article class="dkd-kpi"><div class="dkd-kpi-icon"><i class="bi bi-{{ $k[3] }}"></i></div><div class="dkd-kpi-copy"><span>{{ $k[1] }}</span><strong data-kpi="{{ $k[0] }}">{{ $k[2] }}</strong>@if(in_array($k[0],['sales','profit']))<small>ر.ي</small>@endif</div>@if($k[4])<span class="dkd-trend" data-trend="{{ $k[0] }}"><i class="bi bi-arrow-up-right"></i> {{ $k[4] }}%</span>@elseif($k[0]==='stock')<span class="dkd-stock-note">يتطلب متابعة</span>@endif</article>
    @endif
    @endforeach
  </section>
  @if($financialDashboard)
  <section class="dkd-grid dkd-grid-top">
    <article class="dkd-panel dkd-revenue"><header><h3><i class="bi bi-graph-up-arrow"></i> المبيعات والأرباح</h3><span class="dkd-muted" data-period-label>هذا الشهر</span></header><div class="dkd-chart" id="dkdRevenue" role="img" aria-label="منحنى المبيعات والأرباح"></div></article>
    <article class="dkd-panel"><header><h3><i class="bi bi-pie-chart-fill"></i> المبيعات حسب الأقسام</h3></header><div class="dkd-chart" id="dkdCategories" role="img" aria-label="توزيع المبيعات حسب الأقسام"></div></article>
    <article class="dkd-panel dkd-goal"><header><h3><i class="bi bi-bullseye"></i> تحقيق الهدف</h3></header><div class="dkd-chart" id="dkdGoal" role="img" aria-label="نسبة تحقيق الهدف"></div><p class="dkd-goal-caption" id="dkdGoalCaption"></p>
    @if($goalManage)<form id="dkdGoalForm" class="d-flex flex-wrap gap-2 align-items-center"><label for="dkdGoalInput">هدف الفترة (ر.ي)</label><input id="dkdGoalInput" type="number" min="0" max="999999999999.99" step="0.01" required class="form-control form-control-sm" style="max-width:12rem"><button class="btn btn-sm btn-outline-warning" type="submit">حفظ</button><small id="dkdGoalStatus" role="status"></small></form>@endif</article>
  </section>
  @endif
  <section class="dkd-grid dkd-grid-bottom">
    @if($ordersDashboard)
    <article class="dkd-panel"><header><h3><i class="bi bi-box-seam-fill"></i> تحليل الطلبات</h3></header><div class="dkd-chart" id="dkdOrders" role="img" aria-label="حالات الطلبات"></div></article>
    @endif
    @if($financialDashboard)
    <article class="dkd-panel"><header><h3><i class="bi bi-award-fill"></i> الأكثر مبيعًا</h3></header><div class="dkd-chart" id="dkdProducts" role="img" aria-label="المنتجات الأكثر مبيعًا"></div></article>
    @endif
    @if($ordersDashboard)
    <article class="dkd-panel dkd-activity"><header><h3><i class="bi bi-fire"></i> أوقات الذروة</h3></header><div class="dkd-chart" id="dkdHeat" role="img" aria-label="أوقات نشاط المتجر"></div><div class="dkd-alerts"><strong><i class="bi bi-bell-fill"></i> تنبيهات سريعة</strong><a href="{{ route('admin.preview',['section'=>'sales']) }}">طلبات تحتاج متابعة <i class="bi bi-chevron-left"></i></a>@if($dashboardCan('inventory.view'))<a href="{{ route('admin.preview',['section'=>'store']) }}">مخزون منخفض <i class="bi bi-chevron-left"></i></a>@endif</div></article>
    @endif
    @if($ordersDashboard)
    <article class="dkd-panel dkd-recent"><header><h3><i class="bi bi-bag-check-fill"></i> أحدث الطلبات</h3><a href="{{ route('admin.preview',['section'=>'sales']) }}">عرض الكل <i class="bi bi-chevron-left"></i></a></header><div class="dkd-table-wrap"><table><thead><tr><th>الطلب</th><th>العميلة</th><th>المبلغ (ر.ي)</th><th>الحالة</th></tr></thead><tbody id="dkdRecent"></tbody></tbody></table></div></article>
    @endif
  </section>
  
  @if(!$financialDashboard&&!$ordersDashboard)<p class="dkd-muted">تظهر مؤشرات لوحة القيادة حسب صلاحيات الحساب.</p>@endif
  <p id="dkdChartError" hidden role="status">تعذر تحميل مكتبة الرسومات. تحققي من وجود echarts.min.js داخل public/assets/vendor/echarts.</p>
</div>
<script src="{{ asset('assets/vendor/echarts/echarts.min.js') }}"></script>
<script>{!! file_get_contents(resource_path('js/admin/dashboard/dashboard.js')) !!}</script>
@elseif($section === 'store')
@include('admin.store.index')
@elseif($section === 'sales')
@include('admin.sales.index')
@elseif($section === 'marketing')
@include('admin.marketing.index')
@elseif($section === 'customers')
@include('admin.customers.index')
@elseif($section === 'engagement')
@include('admin.engagement.index')
@elseif($section === 'system')
@include('admin.system.index')
@elseif($section === 'profile')
@include('admin.profile.index')
@else
{{-- Other administrative sections will be designed separately. --}}
@endif
@endsection
