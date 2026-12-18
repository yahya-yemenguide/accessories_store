{{-- Setup only; existing AJAX, authorization and other screens are untouched. --}}
<section data-view="setup" hidden>
  <div class="dk-setup-layout">
    <div class="dk-setup-brand">@include('front.auth.brand')</div>
    <div class="dk-setup-form-panel">
      <div class="dk-setup-crown" aria-hidden="true"><span></span><i class="bi bi-gem"></i><span></span></div>
      <header class="dk-setup-form-heading"><h1>تهيئة {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</h1><p class="dk-auth-sub">إعداد حساب المدير الرئيسي للمتجر</p></header>
      <form data-demo-form="setup" method="post" action="{{ route('auth.setup.store') }}" autocomplete="off">@csrf
        <div class="dk-setup-group">
          <label for="dkSetupName">اسم المدير</label>
          <div class="dk-field"><i class="bi bi-person" aria-hidden="true"></i><input id="dkSetupName" maxlength="255" autocomplete="name" required placeholder="أدخل اسم المدير"></div>
        </div>
        <div class="dk-setup-group">
          <label for="dkSetupKey">مفتاح الإعداد السري</label>
          <div class="dk-field"><i class="bi bi-key" aria-hidden="true"></i><input id="dkSetupKey" type="password" maxlength="64" autocomplete="off" autocapitalize="none" spellcheck="false" dir="ltr" required placeholder="أدخل مفتاح الإعداد السري"><button type="button" data-password aria-label="إظهار مفتاح الإعداد"><i class="bi bi-eye"></i></button></div>
        </div>
        <div class="dk-setup-group">
          <label for="dkSetupEmail">البريد الإلكتروني</label>
          <div class="dk-field"><i class="bi bi-envelope" aria-hidden="true"></i><input id="dkSetupEmail" type="email" maxlength="255" dir="ltr" autocomplete="email" autocapitalize="none" spellcheck="false" required placeholder="name@example.com"></div>
        </div>
        <div class="dk-setup-group">
          <label for="dkSetupUsername">اسم المستخدم</label>
          <div class="dk-field"><i class="bi bi-person-circle" aria-hidden="true"></i><input id="dkSetupUsername" maxlength="100" dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false" required placeholder="اختر اسم مستخدم"></div>
        </div>
        <div class="dk-setup-group">
          <label for="dkSetupPass">كلمة المرور</label>
          <div class="dk-field"><i class="bi bi-lock" aria-hidden="true"></i><input id="dkSetupPass" type="password" minlength="12" maxlength="72" data-strength autocomplete="new-password" required placeholder="12 حرفًا على الأقل"><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div>
          @include('front.auth.strength')
        </div>
        <div class="dk-setup-group">
          <label for="dkSetupConfirm">تأكيد كلمة المرور</label>
          <div class="dk-field"><i class="bi bi-shield-lock" aria-hidden="true"></i><input id="dkSetupConfirm" type="password" minlength="12" maxlength="72" data-confirm autocomplete="new-password" required placeholder="أعد كتابة كلمة المرور"><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div>
        </div>
        <button type="submit" class="dk-primary dk-setup-wide">إنشاء المدير وتهيئة المتجر <i class="bi bi-arrow-left" aria-hidden="true"></i></button>
      </form>
    </div>
  </div>
</section>
