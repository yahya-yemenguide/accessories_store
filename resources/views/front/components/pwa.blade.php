<div id="dkPwa" data-worker="{{ asset('sw.js') }}" data-home="{{ url('/') }}" dir="rtl">
  <aside class="dkpwa-install" hidden aria-label="تثبيت الموقع">
    <div class="dkpwa-brand"><span class="dkpwa-logo"><img src="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt=""></span><div><strong>{{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</strong><small>موقعك المفضل، أقرب إليك</small></div></div>
    <div class="dkpwa-actions"><button type="button" data-pwa-install><i class="bi bi-download" aria-hidden="true"></i> تثبيت الموقع</button><button type="button" data-pwa-dismiss>ليس الآن</button></div>
  </aside>
  <div class="dkpwa-toast" role="status" hidden></div>
  <dialog class="dkpwa-help"><h2>تثبيت الموقع</h2><p data-pwa-help></p><button type="button" data-pwa-close>إغلاق</button></dialog>
</div>
