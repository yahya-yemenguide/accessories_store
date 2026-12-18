@php
$dkIdentity=app(\App\Services\Shared\System\StoreIdentity::class)->data();
$footer=app(\App\Services\Shared\Sales\SalesRules::class)->setting('marketing.footer');
$contactFooter=app(\App\Services\Shared\Sales\SalesRules::class)->setting('marketing.contact',[]);
@endphp
@if($footer['visible'] ?? true)
{{-- دار الكردي | Footer --}}
<footer class="akf" id="darFooter" dir="rtl" aria-label="تذييل {{ $dkIdentity['name'] }}">
  <svg class="akf__wave" viewBox="0 0 1440 72" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="akfGold" x2="0" y2="1"><stop stop-color="#fff1cb"/><stop offset=".32" stop-color="#d29845"/><stop offset=".68" stop-color="#f5d99f"/><stop offset="1" stop-color="#a86629"/></linearGradient></defs><path d="M0 25 Q115 3 236 28 T480 30 Q610 38 720 12 Q830 38 960 30 T1204 28 T1440 25 L1440 72 H0Z" fill="#35180f"/><path d="M0 25 Q115 3 236 28 T480 30 Q610 38 720 12 Q830 38 960 30 T1204 28 T1440 25" stroke="url(#akfGold)" stroke-width="6" fill="none"/><path d="M0 17 Q115 -5 236 20 T480 22 Q610 30 720 4 Q830 30 960 22 T1204 20 T1440 17" stroke="#ffefc8" stroke-opacity=".65" stroke-width="1.5" fill="none"/></svg>
  <div class="akf__container">
    <div class="akf__brandline">
      <a class="akf__brand" href="{{ url('/') }}" aria-label="{{ $dkIdentity['name'] }} - الرئيسية"><span class="akf__brand-inner"><img src="{{ $dkIdentity['mark'] }}" alt="" width="80" height="78"><strong>{{ $dkIdentity['name'] }}</strong><small>{{ $dkIdentity['subtitle'] }}</small></span></a>
      <div class="akf__tagline"><span aria-hidden="true">✦</span> {{ $dkIdentity['tagline'] }} <span aria-hidden="true">✦</span></div>
    </div>
    <div class="akf__main"><div class="akf__columns">
        <section class="akf__column akf__about">
          <h3 class="akf__heading"><i class="bi bi-gem" aria-hidden="true"></i> عن المتجر</h3>
          <p>{{ $footer['about'] ?? trim($dkIdentity['name'].' '.$dkIdentity['subtitle']).'، وجهتك لاختيار الإكسسوارات والقطع الأنيقة التي تعكس ذوقك وتكمّل إطلالتك.' }}</p>
          <div class="akf__links"><a href="{{ route('front.info',['section'=>'about']) }}"><i class="bi bi-gem"></i> من نحن</a></div>
          <div class="akf__small-rule" aria-hidden="true">✧ ── ✦ ── ✧</div>
        </section>
        @if($footer!==null)
          @foreach($footer['groups'] as $group)
          @php
            $visibleItems=array_values(array_filter($group['items']??[],fn($item)=>\App\Services\Shared\Marketing\MarketingPublic::destinationAvailable($item['destination']??'')));
          @endphp
          @if(count($visibleItems))
          <section class="akf__column akf__fold">
            <button type="button" class="akf__heading akf__toggle" aria-expanded="false" aria-controls="akfDynamic{{ $loop->index }}"><span><i class="bi bi-grid"></i> {{ $group['title'] }}</span><i class="bi bi-chevron-down akf__arrow"></i></button>
            <nav class="akf__links" id="akfDynamic{{ $loop->index }}">
              @foreach($visibleItems as $item)<a href="{{ \App\Services\Shared\Marketing\MarketingPublic::link($item['destination']) }}"><i class="bi bi-chevron-left"></i> {{ $item['text'] }}</a>@endforeach
            </nav>
          </section>
          @endif
          @endforeach
        @else
        <section class="akf__column akf__fold">
          <button type="button" class="akf__heading akf__toggle" aria-expanded="false" aria-controls="akfNav"><span><i class="bi bi-grid" aria-hidden="true"></i> روابط المتجر</span><i class="bi bi-chevron-down akf__arrow" aria-hidden="true"></i></button>
          <nav class="akf__links" id="akfNav" aria-label="روابط المتجر">
            <a href="{{ url('/') }}"><i class="bi bi-house-door" aria-hidden="true"></i> الرئيسية</a>
            @if(\App\Services\Shared\Marketing\MarketingPublic::destinationAvailable('categories'))
            <a href="{{ \App\Services\Shared\Marketing\MarketingPublic::link('categories') }}"><i class="bi bi-grid" aria-hidden="true"></i> الأقسام</a>
            @endif
            @if(\App\Services\Shared\Marketing\MarketingPublic::destinationAvailable('new'))
            <a href="{{ \App\Services\Shared\Marketing\MarketingPublic::link('new') }}"><i class="bi bi-stars" aria-hidden="true"></i> المضاف حديثًا</a>
            @endif
            @if(\App\Services\Shared\Marketing\MarketingPublic::destinationAvailable('best'))
            <a href="{{ \App\Services\Shared\Marketing\MarketingPublic::link('best') }}"><i class="bi bi-award" aria-hidden="true"></i> الأكثر مبيعًا</a>
            @endif
            @if(\App\Services\Shared\Marketing\MarketingPublic::destinationAvailable('offers'))
            <a href="{{ \App\Services\Shared\Marketing\MarketingPublic::link('offers') }}"><i class="bi bi-tag" aria-hidden="true"></i> العروض والخصومات</a>
            @endif
          </nav>
        </section>
        <section class="akf__column akf__fold">
          <button type="button" class="akf__heading akf__toggle" aria-expanded="false" aria-controls="akfCare"><span><i class="bi bi-headset" aria-hidden="true"></i> خدمة العملاء</span><i class="bi bi-chevron-down akf__arrow" aria-hidden="true"></i></button>
          <nav class="akf__links" id="akfCare" aria-label="سياسات المتجر">
          @foreach(['faq'=>['question-circle','الأسئلة الشائعة'],'shipping'=>['truck','معلومات التوصيل'],'returns'=>['arrow-left-right','الاستبدال والاسترجاع'],'privacy'=>['shield-check','سياسة الخصوصية'],'terms'=>['file-text','الشروط والأحكام']] as $key=>$item)
          <a href="{{ route('front.info',['section'=>$key]) }}"><i class="bi bi-{{ $item[0] }}" aria-hidden="true"></i> {{ $item[1] }}</a>
          @endforeach
          </nav>
        </section>
        @endif
        <section class="akf__column akf__fold">
          <button type="button" class="akf__heading akf__toggle" aria-expanded="false" aria-controls="akfSocial"><span><i class="bi bi-chat-heart" aria-hidden="true"></i> تواصل معنا</span><i class="bi bi-chevron-down akf__arrow" aria-hidden="true"></i></button>
          <div class="akf__links" id="akfSocial">
            @if(\App\Services\Shared\Marketing\MarketingPublic::destinationAvailable('contact'))
              <a href="{{ \App\Services\Shared\Marketing\MarketingPublic::link('contact') }}"><i class="bi bi-chat-dots"></i> أرسلي رسالة</a>
            @endif
            @if(!empty($contactFooter['whatsapp']))<a href="https://wa.me/{{ ltrim(str_replace(' ','',$contactFooter['whatsapp']),'+') }}"><i class="bi bi-whatsapp"></i> واتساب</a>@endif
            @foreach(['instagram'=>'إنستجرام','tiktok'=>'تيك توك','facebook'=>'فيسبوك'] as $key=>$name)
              @if(!empty($contactFooter[$key]))<a href="{{ $contactFooter[$key] }}" rel="noopener noreferrer"><i class="bi bi-{{ $key }}"></i> {{ $name }}</a>@endif
            @endforeach
            @if(!empty($contactFooter['email']))<a href="mailto:{{ $contactFooter['email'] }}"><i class="bi bi-envelope"></i> البريد الإلكتروني</a>@endif
          </div>
        </section>
      </div></div>
    <div class="akf__divider" aria-hidden="true"><span>✦</span></div>
    <div class="akf__base"><p>© {{ date('Y') }} {{ $dkIdentity['name'] }} {{ $dkIdentity['subtitle'] }} — {{ $footer['copyright'] ?? 'جميع الحقوق محفوظة' }}</p><div class="akf__credit"><span><i class="bi bi-code-slash" aria-hidden="true"></i> تصميم وتطوير الموقع بواسطة</span><strong lang="en">Manar Jomaan</strong><a href="tel:773229574" dir="ltr"><i class="bi bi-telephone" aria-hidden="true"></i> 773229574</a></div></div>
  </div>
</footer>


@endif
