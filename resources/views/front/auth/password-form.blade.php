<form data-demo-form="{{ $kind }}" method="post" autocomplete="off">
  <label for="dk-{{ $kind }}-password">كلمة المرور الجديدة</label>
  <div class="dk-field"><i class="bi bi-lock"></i><input id="dk-{{ $kind }}-password" type="password" minlength="{{ $kind === 'force-password' ? 12 : 8 }}" maxlength="72" data-strength required><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div>
  @include('front.auth.strength')
  <label for="dk-{{ $kind }}-confirm">تأكيد كلمة المرور</label>
  <div class="dk-field"><i class="bi bi-shield-lock"></i><input id="dk-{{ $kind }}-confirm" type="password" minlength="{{ $kind === 'force-password' ? 12 : 8 }}" maxlength="72" data-confirm required><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div>
  <button class="dk-primary" type="submit">{{ $caption }} <i class="bi bi-arrow-left"></i></button>
</form>
