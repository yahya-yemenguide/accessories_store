{{-- Authentication states; authorization is performed on the server. --}}
<section data-view="login-verify" hidden>
  <div class="dk-auth-symbol dk-security-medal"><i class="bi bi-shield-check"></i></div><span class="dk-security-eyebrow">حماية الحساب</span>
  <h1>تأكيد تسجيل الدخول</h1><p class="dk-auth-sub">خطوة أمان إضافية قبل متابعة الدخول.</p>
  <div class="dk-security-note"><i class="bi bi-envelope-lock"></i><span>رمز التحقق إلى <b dir="ltr" data-login-mask></b><small data-otp-expiry data-expires-in="{{ $loginState['expires_in'] ?? '' }}"><span data-otp-caption>الوقت المتبقي:</span> <b dir="ltr" data-otp-time role="timer" style="font-variant-numeric:tabular-nums">--:--</b></small></span></div>
  @include('front.auth.otp',['kind'=>'login'])
  <p class="dk-auth-switchline"><button type="button" class="dk-text-btn" data-go="login">إلغاء والعودة للدخول</button></p>
</section>
<section data-view="force-password" hidden>
  <div class="dk-auth-symbol dk-security-medal"><i class="bi bi-shield-lock"></i></div><span class="dk-security-eyebrow">أول دخول</span>
  <h1>أمّن حسابك</h1><p class="dk-auth-sub">استبدل كلمة المرور المؤقتة بكلمة مرور خاصة بك قبل المتابعة.</p>
  @include('front.auth.password-form',['kind'=>'force-password','caption'=>'تعيين كلمة المرور'])
  <p class="dk-auth-switchline"><button type="button" class="dk-text-btn" data-go="login">إلغاء تسجيل الدخول</button></p>
</section>
<section data-view="invite" hidden>
  <div class="dk-auth-symbol dk-security-medal"><i class="bi bi-envelope-paper"></i></div><span class="dk-security-eyebrow">دعوة الانضمام</span>
  <h1>مرحبًا بك في فريقنا</h1><p class="dk-auth-sub">عيّن كلمة مرور خاصة بك لتفعيل حساب الموظف.</p>
  @include('front.auth.password-form',['kind'=>'invite','caption'=>'تفعيل الحساب'])
  <p class="dk-auth-switchline"><button type="button" class="dk-text-btn" data-go="login">العودة للدخول</button></p>
</section>
<section data-view="google-complete" hidden>
  <div class="dk-auth-symbol dk-security-medal"><span class="dk-google-g" aria-hidden="true">G</span></div><span class="dk-security-eyebrow">حساب Google</span>
  <h1>أكمل حسابك</h1><p class="dk-auth-sub">يمكنك تعيين كلمة مرور إضافية للدخول بالبريد، أو متابعة استخدام Google فقط.</p>
  @include('front.auth.password-form',['kind'=>'google-complete','caption'=>'تعيين كلمة مرور'])
  <p class="dk-auth-switchline"><button type="button" class="dk-text-btn" data-preview-skip>ليس الآن — المتابعة باستخدام Google</button></p>
</section>
<section data-view="google-link" hidden>
  <div class="dk-auth-symbol dk-security-medal"><i class="bi bi-link-45deg"></i></div><span class="dk-security-eyebrow">ربط آمن</span>
  <h1>حسابك موجود بالفعل</h1><p class="dk-auth-sub">تأكد من ملكية الحساب الحالي قبل إضافة Google كطريقة دخول.</p>
  <form data-demo-form="google-link" method="post" autocomplete="off"><label for="dkLinkPass">كلمة المرور الحالية</label><div class="dk-field"><i class="bi bi-lock"></i><input id="dkLinkPass" type="password" required><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div><button type="submit" class="dk-primary">تأكيد الهوية ومتابعة الربط</button></form>
  <p class="dk-auth-switchline"><button type="button" class="dk-text-btn" data-go="forgot">استعادة الحساب</button> · <button type="button" class="dk-text-btn" data-go="login">إلغاء</button></p>
</section>
@foreach([
  'suspended'=>['person-lock','الحساب غير متاح','لا يمكن متابعة الدخول حاليًا. تواصل مع الدعم للتحقق من حالة الحساب.','login','العودة إلى تسجيل الدخول'],
  'expired'=>['clock-history','انتهت الجلسة','حفاظًا على أمان حسابك، يلزم تسجيل الدخول مجددًا.','login','تسجيل الدخول مجددًا'],
  'forbidden'=>['shield-exclamation','صلاحية غير متاحة','لا تمتلك صلاحية تنفيذ هذه العملية. اطلب المساعدة من المسؤول.','login','العودة إلى تسجيل الدخول'],
  'otp-expired'=>['hourglass-split','انتهت صلاحية الرمز','اطلب رمز تحقق جديدًا لإكمال العملية.','forgot','طلب رمز جديد']
] as $state=>$info)
<section data-view="{{ $state }}" hidden>
  <div class="dk-auth-symbol dk-security-medal dk-security-alert"><i class="bi bi-{{ $info[0] }}"></i></div><span class="dk-security-eyebrow">أمان {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</span>
  <h1>{{ $info[1] }}</h1><p class="dk-auth-sub">{{ $info[2] }}</p><button type="button" class="dk-primary" data-go="{{ $info[3] }}">{{ $info[4] }}</button>
</section>
@endforeach
