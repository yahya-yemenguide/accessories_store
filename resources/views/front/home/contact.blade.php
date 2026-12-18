@php
    $contact = app(\App\Services\Shared\Sales\SalesRules::class)->setting('marketing.contact',['visible'=>true]);
    $hasContactDetails = !empty($contact['phone']) || !empty($contact['whatsapp'])
        || !empty($contact['email']) || !empty($contact['hours']);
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

    <div @class(['dkc__layout', 'dkc__layout--form-only' => !$hasContactDetails])>
      @if($hasContactDetails)
      <div class="dkc__info">
        <div class="dkc__section-heading"><span></span><h3>معلومات التواصل</h3><span></span></div>
        <div class="dkc__cards">
          @if(!empty($contact['phone']))<article class="dkc__contact-card dkc__contact-card--phone">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-telephone-fill"></i></span>
            <div class="dkc__card-inner"><h4>الهاتف</h4><p dir="ltr">{{ $contact['phone'] }}</p><a href="tel:{{ $contact['phone'] }}" class="dkc__card-action">اتصال الآن <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div>
          </article>@endif
          @if(!empty($contact['whatsapp']))<article class="dkc__contact-card dkc__contact-card--wa">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-whatsapp"></i></span>
            <div class="dkc__card-inner"><h4>واتساب</h4><p>تواصلي معنا بسهولة</p><a href="https://wa.me/{{ ltrim(str_replace(' ','',$contact['whatsapp']),'+') }}" class="dkc__card-action">مراسلة الآن <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div>
          </article>@endif
          @if(!empty($contact['email']))<article class="dkc__contact-card dkc__contact-card--email">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-envelope-fill"></i></span>
            <div class="dkc__card-inner"><h4>البريد الإلكتروني</h4><p class="dkc__english" dir="ltr">{{ $contact['email'] }}</p><a class="dkc__card-action" href="mailto:{{ $contact['email'] }}">إرسال بريد <i class="bi bi-arrow-left" aria-hidden="true"></i></a></div>
          </article>@endif
          @if(!empty($contact['hours']))<article class="dkc__contact-card dkc__contact-card--hours">
            <span class="dkc__badge" aria-hidden="true"><i class="bi bi-calendar2-week-fill"></i></span>
            <div class="dkc__card-inner"><h4>ساعات العمل</h4><p class="dkc__hours-text">{{ $contact['hours'] }}</p><span class="dkc__card-note">{{ $contact['days'] ?? '' }}</span></div>
          </article>@endif
        </div>
      </div>
      @endif

      {{-- The message is stored as a support ticket. A store email is only
           required for the optional email notification, not to send a message. --}}
      <div class="dkc__form-frame">
        <span class="dkc__ribbon" aria-hidden="true"><i class="bi bi-envelope-paper-heart-fill"></i></span>
        <div class="dkc__form-head"><span class="dkc__tiny-star" aria-hidden="true">✧</span><h3>أرسلي لنا رسالة</h3><div class="dkc__ornament" aria-hidden="true">─ ✦ ─</div></div>
        <form class="dkc__form" id="dkcMessageForm" action="{{ route('front.contact.send') }}" method="POST" data-endpoint="{{ route('front.contact.send') }}">
          @csrf
          <div class="dkc__form-row">
            <label class="dkc__field"><span>الاسم الكامل <em>*</em></span><span class="dkc__input-wrap"><i class="bi bi-person-fill" aria-hidden="true"></i><input name="name" autocomplete="name" placeholder="اكتبي اسمكِ" required maxlength="80"></span></label>
            <label class="dkc__field"><span>رقم الهاتف <em>*</em></span><span class="dkc__input-wrap"><i class="bi bi-telephone-fill" aria-hidden="true"></i><input name="phone" type="tel" autocomplete="tel" placeholder="رقم التواصل" required maxlength="25" inputmode="tel"></span></label>
          </div>
          <label class="dkc__field"><span>البريد الإلكتروني <small>(اختياري)</small></span><span class="dkc__input-wrap"><i class="bi bi-envelope" aria-hidden="true"></i><input name="email" type="email" autocomplete="email" placeholder="بريدك الإلكتروني" maxlength="120" dir="auto"></span></label>
          <label class="dkc__field"><span>موضوع الرسالة <em>*</em></span><span class="dkc__input-wrap"><i class="bi bi-list-ul" aria-hidden="true"></i><select name="subject" required><option value="" selected disabled>اختاري موضوع الرسالة</option><option>استفسار عن منتج</option><option>استفسار عن طلب</option><option>اقتراح أو ملاحظة</option><option>موضوع آخر</option></select><i class="bi bi-chevron-down dkc__select-chevron" aria-hidden="true"></i></span></label>
          <label class="dkc__field"><span>نص الرسالة <em>*</em></span><span class="dkc__input-wrap dkc__input-wrap--area"><i class="bi bi-pencil-square" aria-hidden="true"></i><textarea name="message" rows="4" maxlength="1000" required placeholder="اكتبي تفاصيل رسالتكِ هنا..."></textarea></span></label>
          <button class="dkc__submit" type="submit"><i class="bi bi-send-fill" aria-hidden="true"></i><span>إرسال الرسالة</span><span class="dkc__submit-spark" aria-hidden="true">✦</span></button>
          <p class="dkc__feedback" id="dkcFeedback" role="status" aria-live="polite"></p>
        </form>
        <div class="dkc__base-engrave" aria-hidden="true">❖ ── ✦ ── ❖</div>
      </div>
    </div>
  </div>
</section>


@endif

