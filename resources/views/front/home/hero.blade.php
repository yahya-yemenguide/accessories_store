<section class="ys-hero" id="ysHero" aria-label="العروض الرئيسية" aria-roledescription="عرض شرائح" data-interval="5000">
  <div class="ys-hero__slides">
    <article class="ys-hero__slide is-current" data-slide="0" aria-hidden="false">
      <picture class="ys-hero__picture">
        <source media="(max-width: 767px)" srcset="{{ asset('assets/images/front/banners/hero-1-mobile.webp') }}">
        <img class="ys-hero__photo" src="{{ asset('assets/images/front/banners/hero-1-desktop.webp') }}" alt="فضيات لامعة وقلائد وخواتم وأقراط فضية فاخرة" fetchpriority="high" decoding="async">
      </picture>
      <div class="ys-hero__shade" aria-hidden="true"></div>
      <div class="ys-hero__content">
        <div class="ys-hero__eyebrow"><span class="ys-hero__star">✦</span><span>SILVER EDIT</span></div>
        <h1 class="ys-hero__title"><span>بريق الفضة...</span><strong>أناقة لا تنتهي</strong></h1>
        <p class="ys-hero__copy">اكتشفي القلائد والخواتم والأساور الفضية بتفاصيل راقية تضيء إطلالتكِ.</p>
        <a class="ys-hero__cta" href="{{ route('front.products', array_filter(['category'=>collect($storeCategories ?? [])->firstWhere('name','الفضيات')['id']??null])) }}" aria-label="اكتشفي الفضيات"><span>اكتشفي الفضيات</span><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
      </div>
      <span class="ys-hero__signature" aria-hidden="true">♡</span>
    </article>
    <article class="ys-hero__slide" data-slide="1" aria-hidden="true" inert>
      <picture class="ys-hero__picture">
        <source media="(max-width: 767px)" srcset="{{ asset('assets/images/front/banners/hero-2-mobile.webp') }}">
        <img class="ys-hero__photo" src="{{ asset('assets/images/front/banners/hero-2-desktop.webp') }}" alt="إكسسوارات مطلية بالذهب من سلاسل وأساور وأقراط" loading="lazy" decoding="async">
      </picture>
      <div class="ys-hero__shade" aria-hidden="true"></div>
      <div class="ys-hero__content">
        <div class="ys-hero__eyebrow"><span class="ys-hero__star">✦</span><span>GOLDEN TOUCH</span></div>
        <h2 class="ys-hero__title"><span>لمسات ذهبية...</span><strong>تليق بكِ</strong></h2>
        <p class="ys-hero__copy">مجموعة من المطليات الذهبية تجمع بين اللمعان الناعم والتصميم الأنيق.</p>
        <a class="ys-hero__cta" href="{{ route('front.products', array_filter(['category'=>collect($storeCategories ?? [])->firstWhere('name','المطليات')['id']??null])) }}" aria-label="تصفّحي المطليات"><span>تصفّحي المطليات</span><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
      </div>
      <span class="ys-hero__signature" aria-hidden="true">♡</span>
    </article>
    <article class="ys-hero__slide" data-slide="2" aria-hidden="true" inert>
      <picture class="ys-hero__picture">
        <source media="(max-width: 767px)" srcset="{{ asset('assets/images/front/banners/hero-3-mobile.webp') }}">
        <img class="ys-hero__photo" src="{{ asset('assets/images/front/banners/hero-3-desktop.webp') }}" alt="ساعتان نسائيتان فاخرتان من الذهبي والفضي" loading="lazy" decoding="async">
      </picture>
      <div class="ys-hero__shade" aria-hidden="true"></div>
      <div class="ys-hero__content">
        <div class="ys-hero__eyebrow"><span class="ys-hero__star">✦</span><span>TIMELESS MOMENTS</span></div>
        <h2 class="ys-hero__title"><span>كل لحظة...</span><strong>تستحق الأناقة</strong></h2>
        <p class="ys-hero__copy">ساعات نسائية أنيقة بتفاصيل ذهبية وفضية تليق بكل مناسبة.</p>
        <a class="ys-hero__cta" href="{{ route('front.products', array_filter(['category'=>collect($storeCategories ?? [])->firstWhere('name','الساعات')['id']??null])) }}" aria-label="اكتشفي الساعات"><span>اكتشفي الساعات</span><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
      </div>
      <span class="ys-hero__signature" aria-hidden="true">♡</span>
    </article>
    <article class="ys-hero__slide" data-slide="3" aria-hidden="true" inert>
      <picture class="ys-hero__picture">
        <source media="(max-width: 767px)" srcset="{{ asset('assets/images/front/banners/hero-4-mobile.webp') }}">
        <img class="ys-hero__photo" src="{{ asset('assets/images/front/banners/hero-4-desktop.webp') }}" alt="حقيبة كريمية مع وشاح حريري ونظارات شمسية أنيقة" loading="lazy" decoding="async">
      </picture>
      <div class="ys-hero__shade" aria-hidden="true"></div>
      <div class="ys-hero__content">
        <div class="ys-hero__eyebrow"><span class="ys-hero__star">✦</span><span>THE SIGNATURE LOOK</span></div>
        <h2 class="ys-hero__title"><span>تفاصيل صغيرة...</span><strong>تصنع فرقًا كبيرًا</strong></h2>
        <p class="ys-hero__copy">حقائب أنيقة ونظارات راقية تمنح إطلالتك لمسة لا تُنسى.</p>
        <a class="ys-hero__cta" href="{{ route('front.products') }}" aria-label="تسوّقي الآن"><span>تسوّقي الآن</span><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
      </div>
      <span class="ys-hero__signature" aria-hidden="true">♡</span>
    </article>
    <article class="ys-hero__slide" data-slide="4" aria-hidden="true" inert>
      <picture class="ys-hero__picture">
        <source media="(max-width: 767px)" srcset="{{ asset('assets/images/front/banners/hero-5-mobile.webp') }}">
        <img class="ys-hero__photo" src="{{ asset('assets/images/front/banners/hero-5-desktop.webp') }}" alt="علب هدايا ساتان وطقم من اللؤلؤ والمجوهرات" loading="lazy" decoding="async">
      </picture>
      <div class="ys-hero__shade" aria-hidden="true"></div>
      <div class="ys-hero__content">
        <div class="ys-hero__eyebrow"><span class="ys-hero__star">✦</span><span>THE GIFT EDIT</span></div>
        <h2 class="ys-hero__title"><span>لأن أجمل الهدايا...</span><strong>من القلب</strong></h2>
        <p class="ys-hero__copy">أطقم إكسسوارات وهدايا مميزة بتغليف أنيق لكل لحظة تستحق الاحتفال.</p>
        <a class="ys-hero__cta" href="{{ route('front.products') }}" aria-label="اختاري هديتك"><span>اختاري هديتك</span><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
      </div>
      <span class="ys-hero__signature" aria-hidden="true">♡</span>
    </article>
  </div>
  <div class="ys-hero__controls" role="group" aria-label="اختيار صورة البانر">
    <button class="ys-hero__dot is-current" type="button" data-go="0" aria-label="عرض الصورة 1 من 5" aria-pressed="true"><span class="ys-hero__dot-track"></span></button>
    <button class="ys-hero__dot" type="button" data-go="1" aria-label="عرض الصورة 2 من 5" aria-pressed="false"><span class="ys-hero__dot-track"></span></button>
    <button class="ys-hero__dot" type="button" data-go="2" aria-label="عرض الصورة 3 من 5" aria-pressed="false"><span class="ys-hero__dot-track"></span></button>
    <button class="ys-hero__dot" type="button" data-go="3" aria-label="عرض الصورة 4 من 5" aria-pressed="false"><span class="ys-hero__dot-track"></span></button>
    <button class="ys-hero__dot" type="button" data-go="4" aria-label="عرض الصورة 5 من 5" aria-pressed="false"><span class="ys-hero__dot-track"></span></button>
  </div>
  <span class="ys-hero__fine-line" aria-hidden="true"></span>
</section>

