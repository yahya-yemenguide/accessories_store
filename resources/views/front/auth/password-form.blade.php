<form data-demo-form="{{ $kind }}" autocomplete="off">
  <label for="dk-{{ $kind }}-password">كلمة المرور الجديدة</label>
  <div class="dk-field"><i class="bi bi-lock"></i><input id="dk-{{ $kind }}-password" type="password" minlength="8" maxlength="128" data-strength required><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div>
  @include('front.auth.strength')
  <label for="dk-{{ $kind }}-confirm">تأكيد كلمة المرور</label>
  <div class="dk-field"><i class="bi bi-shield-lock"></i><input id="dk-{{ $kind }}-confirm" type="password" minlength="8" maxlength="128" data-confirm required><button type="button" data-password aria-label="إظهار كلمة المرور"><i class="bi bi-eye"></i></button></div>
  <button class="dk-primary" type="submit">{{ $caption }} <i class="bi bi-arrow-left"></i></button>
</form>
