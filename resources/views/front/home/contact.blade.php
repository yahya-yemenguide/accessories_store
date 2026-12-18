@php
    $contact = app(\App\Services\Shared\Sales\SalesRules::class)->setting('marketing.contact',['visible'=>true]);
    $contactPhone = trim((string) ($contact['phone'] ?? ''));
    $contactWhatsapp = preg_replace('/[^0-9]/', '', (string) ($contact['whatsapp'] ?? ''));
    $contactEmail = trim((string) ($contact['email'] ?? ''));
    $contactHours = trim((string) ($contact['hours'] ?? ''));
    $contactDays = trim((string) ($contact['days'] ?? ''));
    $canChat = auth()->check() && app(\App\Services\Front\Auth\CustomerAccess::class)->allowed(auth()->user());
@endphp
@if($contact['visible'] ?? true)
<section class="dkc" id="darContact" dir="rtl" aria-labelledby="dkcTitle">
  <div class="dkc__ambient" aria-hidden="true"></div>
  <div class="dkc__shell">
    <header class="dkc__heading">
      <span class="dkc__crown" aria-hidden="true">♛</span>
      <div class="dkc__title-line"><span aria-hidden="true">✦ ───</span><h2 id="dkcTitle">تواصل معنا</h2><span aria-hidden="true">─── ✦</span></div>
      <p>نحن هنا للإجابة على استفساراتك ومساعدتك في اختيار الأنسب لكِ.</p>
    </header>

    <div class="dkc__layout">
      <div class="dkc__info">
        <div class="dkc__section-heading"><span></span><h3>معلومات التواصل</h3><span></span></div>
        {{-- Always keep all four cards, even before their data is configured. --}}
        <div class="dkc__cards">
          <article class="dkc__contact-card dkc__contact-card--phone">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
            <div class="dkc__card-inner">
              <h4>الهاتف</h4>
              <p dir="ltr">{{ $contactPhone !== '' ? $contactPhone : '—' }}</p>
              @if($contactPhone !== '')
                <a href="tel:{{ $contactPhone }}" class="dkc__card-action">اتصال الآن <i class="bi bi-arrow-left" aria-hidden="true"></i></a>
              @else
                <button type="button" class="dkc__card-action dkc__card-action--disabled" disabled>اتصال الآن <i class="bi bi-arrow-left" aria-hidden="true"></i></button>
              @endif
            </div>
          </article>
          <article class="dkc__contact-card dkc__contact-card--wa">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-whatsapp"></i></span>
            <div class="dkc__card-inner">
              <h4>واتساب</h4>
              @if($contactWhatsapp !== '')
                <p>تواصلي معنا بسهولة</p>
                <a href="https://wa.me/{{ $contactWhatsapp }}" class="dkc__card-action">مراسلة الآن <i class="bi bi-arrow-left" aria-hidden="true"></i></a>
              @else
                <p>—</p>
                <button type="button" class="dkc__card-action dkc__card-action--disabled" disabled>مراسلة الآن <i class="bi bi-arrow-left" aria-hidden="true"></i></button>
              @endif
            </div>
          </article>
          <article class="dkc__contact-card dkc__contact-card--email">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-envelope-fill"></i></span>
            <div class="dkc__card-inner">
              <h4>البريد الإلكتروني</h4>
              <p class="dkc__english" dir="ltr">{{ $contactEmail !== '' ? $contactEmail : '—' }}</p>
              @if($contactEmail !== '')
                <a class="dkc__card-action" href="mailto:{{ $contactEmail }}">إرسال بريد <i class="bi bi-arrow-left" aria-hidden="true"></i></a>
              @else
                <button type="button" class="dkc__card-action dkc__card-action--disabled" disabled>إرسال بريد <i class="bi bi-arrow-left" aria-hidden="true"></i></button>
              @endif
            </div>
          </article>
          <article class="dkc__contact-card dkc__contact-card--hours">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-calendar2-week-fill"></i></span>
            <div class="dkc__card-inner">
              <h4>ساعات العمل</h4>
              <p class="dkc__hours-text">{{ $contactHours !== '' ? $contactHours : '—' }}</p>
              <span class="dkc__card-note">{{ $contactDays !== '' ? $contactDays : '—' }}</span>
            </div>
          </article>
        </div>
      </div>

      <div class="dkc__chat-panel">
        <div class="dkc__chat-copy">
          <span class="dkc__chat-icon" aria-hidden="true"><i class="bi bi-chat-dots-fill"></i></span>
          <div>
            <h3>خدمة العملاء</h3>
            <p>{{ $canChat ? 'تحدثي معنا وتابعي ردودنا في محادثتك الخاصة.' : 'سجلي الدخول لتتمكني من مراسلة المتجر ومتابعة الردود.' }}</p>
          </div>
        </div>
        <a class="dkc__chat-link" href="{{ route('front.customer.panel',['section'=>'chat']) }}">
          <i class="bi {{ $canChat ? 'bi-chat-dots' : 'bi-box-arrow-in-right' }}" aria-hidden="true"></i>
          {{ $canChat ? 'ابدئي المحادثة' : 'سجلي الدخول للمحادثة' }}
          <i class="bi bi-arrow-left" aria-hidden="true"></i>
        </a>
      </div>
    </div>
  </div>
</section>


@endif

