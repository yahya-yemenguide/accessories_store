@php($strip = app(\App\Services\Shared\Sales\SalesRules::class)->setting('marketing.strip',['visible'=>false,'items'=>[],'speed'=>20]))
@if(!empty($strip['visible']) && !empty($strip['items']))
<div class="announcement-bar" aria-label="أخبار وعروض المتجر">
  <div class="announcement-window" aria-live="off">
    <div class="announcement-marquee" id="announcementMarquee" style="animation-duration:{{ (int)$strip['speed'] }}s">
      @for ($repeat = 0; $repeat < 2; $repeat++)
        <div class="announcement-sequence" @if ($repeat === 1) aria-hidden="true" @endif>
          @foreach($strip['items'] as $item)
            <span class="announcement-item"><i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i> {{ $item['text'] }}</span>
            <span class="announcement-sparkle" aria-hidden="true">✦</span>
          @endforeach
        </div>
      @endfor
    </div>
  </div>
</div>
@endif
