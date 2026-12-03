<header class="da-header">
  <div class="da-header-start"><button type="button" class="da-icon da-menu" id="daMenu" aria-controls="daSidebar" aria-expanded="true" aria-label="القائمة الجانبية"><i class="bi bi-list"></i></button><div class="da-heading"><small>دار الكردي <span> / </span> الإدارة</small><h1>{{ $title }}</h1></div></div>
  <div class="da-header-actions">
    <a class="da-icon da-view-store" href="{{ url('/') }}" title="عرض المتجر" aria-label="عرض المتجر"><i class="bi bi-box-arrow-up-left"></i></a>
    <button class="da-icon" id="daTheme" type="button" aria-label="تبديل المظهر" title="تبديل المظهر" aria-pressed="false"><i class="bi bi-moon-stars"></i></button>
    <div class="da-account"><button type="button" class="da-profile" id="daProfile" aria-expanded="false" aria-controls="daAccountMenu"><span class="da-avatar"><i class="bi bi-person-fill"></i></span><span class="da-profile-text"><strong>الإدارة</strong><small>معاينة التصميم</small></span><i class="bi bi-chevron-down da-profile-chevron"></i></button><div class="da-account-menu" id="daAccountMenu" hidden><a href="{{ url('/') }}"><i class="bi bi-shop"></i> العودة للمتجر</a></div></div>
  </div>
</header>
