<style>{!! file_get_contents(resource_path('css/front/customer/settings/account-security.css')) !!}</style>
<div class="dks-access" data-dks-access hidden>
  <section class="dks-access-card">
    <h3><span class="dks-icon"><i class="bi bi-key"></i></span> طرق تسجيل الدخول</h3>
    <div class="dks-access-row"><i class="bi bi-envelope-lock"></i><span><strong>البريد وكلمة المرور</strong><small>تسجيل الدخول بكلمة المرور</small></span></div>
  </section>
  <section class="dks-access-card">
    <h3><span class="dks-icon"><i class="bi bi-phone"></i></span> الأجهزة والجلسات</h3>
    <div class="dks-access-row"><i class="bi bi-laptop"></i><span><strong>الجهاز الحالي</strong><small>جلسة تسجيل الدخول الحالية</small></span><small>الحالية</small></div>
  </section>
  <section class="dks-access-card">
    <h3><span class="dks-icon"><i class="bi bi-shield-check"></i></span> التحقق من البريد</h3>
    <div class="dks-access-row"><i class="bi bi-envelope-check"></i><span><strong>التحقق بالبريد</strong><small data-dks-2fa>{{ auth()->user()->email_verified_at ? "البريد مؤكّد" : "البريد غير مؤكّد" }}</small></span></div>
  </section>
  <p class="dks-form-status" data-dks-access-status role="status"></p>
</div>
