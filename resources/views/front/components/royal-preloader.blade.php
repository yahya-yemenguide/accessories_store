{{-- Storefront theme only: no dependency on admin files or loading timing. --}}
@if(is_file(resource_path('css/front/common/client-theme.css')) && is_file(resource_path('js/front/common/client-theme.js')))
<style data-dk-theme-style>{!! file_get_contents(resource_path('css/front/common/client-theme.css')) !!}</style>
<script>{!! file_get_contents(resource_path('js/front/common/client-theme.js')) !!}</script>
@endif
<div id="dkRoyalIntro" class="dkri" role="status" aria-label="جاري تحميل {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}" aria-hidden="true">
    <div class="dkri-aura" aria-hidden="true"></div>
    <div class="dkri-ribbon dkri-ribbon--a" aria-hidden="true"></div><div class="dkri-ribbon dkri-ribbon--b" aria-hidden="true"></div>
    <div class="dkri-center">
        <div class="dkri-stage" aria-hidden="true">
            <div class="dkri-light"></div><div class="dkri-orbit"></div>
            <div class="dkri-medal"><img id="dkRoyalMark" src="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="" width="240" height="240" fetchpriority="high" decoding="async"></div>
            <span class="dkri-star dkri-star--a">✦</span><span class="dkri-star dkri-star--b">✧</span><span class="dkri-star dkri-star--c">✦</span><span class="dkri-star dkri-star--d">✧</span>
        </div>
        <div class="dkri-name">{{ \App\Services\Shared\System\StoreIdentity::current()['name'] }}</div><div class="dkri-sub">{{ \App\Services\Shared\System\StoreIdentity::current()['subtitle'] }}</div>
        <div class="dkri-rule" aria-hidden="true"><span>✦</span></div>
        <div class="dkri-track" aria-hidden="true"><span></span></div>
    </div>
</div>
{{-- Shared storefront interactions: available before each existing section script. --}}
<style>{!! file_get_contents(resource_path('css/front/common/client-interactions.css')) !!}</style>
<script>window.DKDraftOwner = "{{ hash('sha256', session()->getId().'|'.(auth()->id() ?? 'guest')) }}"; window.DKDraftGuest = {{ auth()->check() ? 'false' : 'true' }};</script>
<script>{!! file_get_contents(resource_path('js/front/common/client-interactions.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/front/common/client-drafts.js')) !!}</script>
