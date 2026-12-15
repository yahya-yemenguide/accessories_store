<style>{!! file_get_contents(resource_path('css/front/customer/settings/account-security.css')) !!}</style>
<div class="dks-access" data-dks-access data-local="{{ app()->environment('local') ? '1' : '0' }}" hidden>
  <section class="dks-access-card">
    <h3><span class="dks-icon"><i class="bi bi-key"></i></span> طرق تسجيل الدخول</h3>
    <div class="dks-access-row"><i class="bi bi-envelope-lock"></i><span><strong>البريد وكلمة المرور</strong><small>الدخول التقليدي — معاينة</small></span></div>
    <div class="dks-access-row"><i class="bi bi-google"></i><span><strong>Google</strong><small data-dks-google>غير مرتبط — مثال</small></span><button type="button" data-dks-access-action="google">ربط</button></div>
  </section>
  <section class="dks-access-card">
    <h3><span class="dks-icon"><i class="bi bi-phone"></i></span> الأجهزة والجلسات</h3>
    <div class="dks-access-row"><i class="bi bi-laptop"></i><span><strong>الجهاز الحالي</strong><small>جلسة تجريبية</small></span><small>الحالية</small></div>
    <div class="dks-access-row" data-dks-device><i class="bi bi-phone"></i><span><strong>هاتف آخر</strong><small>جلسة تجريبية</small></span><button type="button" data-dks-access-action="session">إنهاء</button></div>
    <div class="dks-dialog-actions"><button type="button" data-dks-access-action="all">إنهاء الجلسات الأخرى</button></div>
  </section>
  <section class="dks-access-card">
    <h3><span class="dks-icon"><i class="bi bi-shield-check"></i></span> التحقق بخطوتين</h3>
    <div class="dks-access-row"><i class="bi bi-envelope-check"></i><span><strong>التحقق بالبريد</strong><small data-dks-2fa>غير مفعّل — معاينة</small></span><button type="button" data-dks-access-action="2fa">تفعيل</button></div>
  </section>
  <p class="dks-form-status" data-dks-access-status role="status"></p>
</div>
