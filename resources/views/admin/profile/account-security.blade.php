<style>{!! file_get_contents(resource_path('css/admin/profile/account-security.css')) !!}</style>
<details class="dap-panel" id="dapSecurity" open data-local="{{ app()->environment('local') ? '1' : '0' }}">
  <summary><span class="dap-icon"><i class="bi bi-shield-check"></i></span><strong>أمان الحساب والأجهزة</strong><i class="bi bi-chevron-down"></i></summary>
  <div class="dap-body">
    <div class="dap-security-item"><span class="dap-security-icon"><i class="bi bi-envelope-lock"></i></span><strong>التحقق الأمني</strong><small>رمز الدخول للإدارة — سياسة الأمان تحددها البرمجة</small></div>
    <div class="dap-security-item"><span class="dap-security-icon"><i class="bi bi-laptop"></i></span><strong>الجهاز الحالي</strong><small>جلسة وهمية للمعاينة</small></div>
    <div class="dap-security-item" data-dap-preview-device><span class="dap-security-icon"><i class="bi bi-phone"></i></span><strong>جهاز آخر</strong><small>جلسة وهمية للمعاينة</small><button class="dap-gold" type="button" data-dap-security-action="one">إنهاء الجلسة</button></div>
    <small data-dap-security-status role="status"></small>
  </div>
  <footer><button class="dap-gold" type="button" data-dap-security-action="all">إنهاء الجلسات الأخرى</button></footer>
</details>
<dialog id="dapSecurityConfirm" aria-labelledby="dapSecurityTitle"><header><h2 id="dapSecurityTitle">تأكيد الإجراء</h2><button type="button" data-dap-security-close aria-label="إغلاق">×</button></header><div class="dap-body"><p>معاينة فقط؛ لن يتم إنهاء أي جلسة حقيقية.</p></div><footer><button type="button" data-dap-security-close>إلغاء</button><button type="button" class="dap-gold" data-dap-security-confirm>تأكيد المعاينة</button></footer></dialog>
<script>{!! file_get_contents(resource_path('js/admin/profile/account-security.js')) !!}</script>
