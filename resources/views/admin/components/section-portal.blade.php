<style>{!! file_get_contents(resource_path('css/admin/common/section-portal.css')) !!}</style>
<section class="dsp" aria-labelledby="dspTitle" data-royal-path>
    <header class="dsp-title"><span class="dsp-title-rule" aria-hidden="true"></span><h1 id="dspTitle"><i class="bi bi-{{ $portalIcon }}" aria-hidden="true"></i> {{ $portalTitle }}</h1><span class="dsp-title-rule" aria-hidden="true"></span></header>
    <div class="dsp-path" role="group" aria-label="{{ $portalTitle }}">
        <svg class="dsp-chain" viewBox="0 0 1000 32" preserveAspectRatio="none" aria-hidden="true">
          <defs><linearGradient id="dspChainGold" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#fff1b9"/><stop offset=".38" stop-color="#d6a34e"/><stop offset=".72" stop-color="#9c6327"/><stop offset="1" stop-color="#f1cc80"/></linearGradient></defs>
          <path d="M4 15 Q250 28 500 15 T996 15" fill="none" stroke="#6f431b" stroke-width="10" vector-effect="non-scaling-stroke"/>
          <path d="M4 12 Q250 25 500 12 T996 12" fill="none" stroke="url(#dspChainGold)" stroke-width="7" vector-effect="non-scaling-stroke"/>
        </svg>
        @foreach($portalItems as $portalItem)
            <button type="button" class="dsp-node{{ $loop->first ? ' is-active' : '' }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                <span class="dsp-medallion" aria-hidden="true"><i class="bi bi-{{ $portalItem[0] }}"></i></span>
                <span class="dsp-jewel" aria-hidden="true"></span>
                <span class="dsp-label">{{ $portalItem[1] }}</span>
            </button>
        @endforeach
    </div>
    <div class="dsp-content"></div>
</section>
<script>{!! file_get_contents(resource_path('js/admin/common/section-portal.js')) !!}</script>
