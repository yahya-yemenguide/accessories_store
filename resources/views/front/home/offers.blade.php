@if(!empty($liveOffers))
<section class="silk-offers" id="akOffers" dir="rtl" aria-labelledby="silkOffersTitle"
  style="--silk-stage:url('{{ asset('assets/images/front/offers/silk-boutique-stage.webp') }}'); --silk-mobile-stage:url('{{ asset('assets/images/front/offers/silk-boutique-mobile-v6.webp') }}')">
  <div class="silk-offers__inner">
    <header class="silk-offers__heading">
      <span class="silk-offers__bow" aria-hidden="true">✧</span>
      <div class="silk-offers__title-frame"><h2 id="silkOffersTitle">العروض والخصومات</h2></div>
      <p class="silk-offers__tagline">عروض حصرية لفترة محدودة <i class="bi bi-clock" aria-hidden="true"></i></p>
    </header>
    <div class="silk-offers__viewport" id="silkOffersViewport" tabindex="0" role="region" aria-label="العروض المتاحة">
      <div class="silk-offers__track">
        @foreach($liveOffers as $offer)
          <article class="silk-offers__card" aria-label="{{ $offer['name'] }}">
            <div class="silk-offers__photo">
              <div class="silk-offers__photo-sheen" aria-hidden="true"></div>
              <img src="{{ $offer['image'] }}" alt="{{ $offer['name'] }}" loading="lazy" width="560" height="730">
              <div class="silk-offers__seal" aria-label="{{ $offer['kind'] }}"><small>{{ $offer['kind'] }}</small><strong>{{ $offer['label'] }}</strong></div>
            </div>
            <div class="silk-offers__content">
              <span class="silk-offers__diamond" aria-hidden="true">◇</span>
              <h3>{{ $offer['name'] }}</h3>
              <p class="silk-offers__description">{{ $offer['description'] }}</p>
              <div class="silk-offers__rule" aria-hidden="true"></div>
              @if($offer['details'])<p class="silk-offers__description">{{ $offer['details'] }}</p>@endif
              @if($offer['code'])<div class="silk-offers__price" dir="ltr">{{ $offer['code'] }}</div>@endif
              <button type="button" class="silk-offers__cta" data-silk-detail data-name="{{ $offer['name'] }}" data-label="{{ $offer['kind'] }} {{ $offer['label'] }}" data-description="{{ $offer['description'] }}" data-conditions="{{ $offer['details'] }}" data-code="{{ $offer['code'] }}" data-url="{{ $offer['url'] }}">تفاصيل العرض <i class="bi bi-arrow-left" aria-hidden="true"></i></button>
            </div>
          </article>
        @endforeach
      </div>
    </div>
    <div class="silk-offers__navigator" aria-label="التنقل بين العروض">
      <div class="silk-offers__meter" id="silkOffersMeter" role="slider" tabindex="0" aria-label="مسطرة العروض" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
        <div class="silk-offers__meter-fill"></div><span class="silk-offers__meter-gem">✦</span>
      </div>
      <div class="silk-offers__dots" aria-hidden="true">@foreach($liveOffers as $offer)<i @class(['is-active'=>$loop->first])></i>@endforeach</div>
    </div>
  </div>
  <dialog class="silk-offers__dialog" id="silkOffersDialog" aria-labelledby="silkOffersDialogTitle">
    <form method="dialog"><button type="submit" class="silk-offers__close" aria-label="إغلاق">×</button></form>
    <span class="silk-offers__dialog-gem" aria-hidden="true">✦</span>
    <h3 id="silkOffersDialogTitle"></h3>
    <p id="silkOffersDialogDescription"></p><a class="silk-offers__cta" id="silkOfferLink" href="{{ route('front.products') }}">تسوّقي العرض <i class="bi bi-arrow-left"></i></a>
  </dialog>
</section>


@endif
