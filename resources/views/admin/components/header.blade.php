@php
$headerPermissions=app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user());
$headerSections=array_keys(array_filter(\App\Services\Admin\Auth\AdminAccess::SECTIONS,fn($unused,$key)=>\App\Services\Admin\Auth\AdminAccess::canSeeSection($key,$headerPermissions),ARRAY_FILTER_USE_BOTH));
@endphp
<header class="da-header">
  <span class="da-pearl-silk" aria-hidden="true"></span>
  <span class="da-pearl-gloss" aria-hidden="true"></span>
  <svg class="da-royal-edge" viewBox="0 0 1200 36" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="daPearlEdge"><stop class="da-edge-start" offset="0"/><stop class="da-edge-middle" offset=".5"/><stop class="da-edge-end" offset="1"/></linearGradient><linearGradient id="daGoldEdge"><stop stop-color="#ecc58c"/><stop offset=".5" stop-color="#bd8234"/><stop offset="1" stop-color="#ecc58c"/></linearGradient></defs><path d="M0 0H1200V5C1010 23 826 13 650 13C621 13 615 25 600 30C585 25 579 13 550 13C374 13 190 23 0 5Z" fill="url(#daPearlEdge)"/><path d="M0 5C190 23 374 13 550 13C579 13 585 25 600 30C615 25 621 13 650 13C826 13 1010 23 1200 5" fill="none" stroke="url(#daGoldEdge)" stroke-width="2.2" vector-effect="non-scaling-stroke"/></svg>
  <span class="da-royal-jewel" aria-hidden="true">✦</span>
  <div class="da-header-start"><button type="button" class="da-icon da-menu" id="daMenu" aria-controls="daSidebar" aria-expanded="false" aria-label="فتح القائمة الجانبية"><span class="da-menu-glyph" aria-hidden="true"><span></span><span></span><span></span><b></b></span></button></div>
  <form class="da-search" role="search" id="daSearch" data-base="{{ url('/admin') }}" data-sections="{{ implode(',',$headerSections) }}" data-account-tabs="{{ implode(',',array_values(array_filter(['customers','employees','roles','audit'],fn($key)=>in_array($key.'.view',app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user()),true)))) }}" aria-label="البحث في الإدارة">
    <input type="search" name="q" placeholder="ابحث في المتجر..." aria-label="البحث في الإدارة" autocomplete="off" aria-controls="dasResults" aria-expanded="false">
    <button type="submit" aria-label="بحث"><i class="bi bi-search" aria-hidden="true"></i></button>
    <div id="dasResults" class="das-results" hidden aria-label="نتائج البحث"><div class="das-top"><strong>نتائج البحث</strong><button type="button" id="dasClose" aria-label="إغلاق البحث"><i class="bi bi-x-lg"></i></button></div><div id="dasList" class="das-list"></div><p id="dasStatus" role="status" aria-live="polite"></p></div>
  </form>
  <div class="da-header-actions">

    <button class="da-icon" id="daTheme" type="button" aria-label="تبديل المظهر" title="تبديل المظهر" aria-pressed="false"><i class="bi bi-moon-stars"></i></button>
    @if(in_array('notifications.view',$headerPermissions,true))
    <div class="da-notification" id="danMini" data-base="{{ url('/admin') }}">
      <button type="button" class="da-icon da-bell" id="daBell" aria-label="الإشعارات" aria-expanded="false" aria-controls="daNoticePanel"><i class="bi bi-bell" aria-hidden="true"></i><span class="dan-badge" data-dan-total hidden></span></button>
      <dialog class="da-notice-panel dan-mini" id="daNoticePanel" aria-labelledby="danMiniTitle" hidden>
        <header class="dan-head"><span class="dan-medal"><i class="bi bi-bell-fill"></i></span><strong id="danMiniTitle">الإشعارات</strong><span class="dan-count" data-dan-label></span><button class="dan-close" type="button" aria-label="إغلاق الإشعارات"><i class="bi bi-x-lg"></i></button></header>
        <div class="dan-toolbar"><button type="button" class="dan-mark" data-dan-mark><i class="bi bi-check2-all"></i> قراءة الكل</button></div>
        <div class="dan-list" data-dan-list></div>
        <footer class="dan-footer"><a class="dan-gold" href="{{ route('admin.notifications') }}">عرض جميع الإشعارات <i class="bi bi-chevron-left"></i></a></footer>
      </dialog>
    </div>
    @endif
    <div class="da-account"><a class="da-profile" href="{{ url('/admin/profile') }}" aria-label="الملف الشخصي"><span class="da-avatar">@if(is_string(auth()->user()->avatar) && preg_match('/\Aadmin-avatars\/[a-f0-9]{40}\.(jpg|png|webp)\z/D',auth()->user()->avatar))<img src="{{ route('admin.management.avatar',['v'=>sha1(auth()->user()->avatar)]) }}" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%">@else<i class="bi bi-person-fill"></i>@endif</span><span class="da-profile-text"><strong data-live-profile-name>{{ auth()->user()->name }}</strong></span></a></div>
  </div>
</header>

<style>{!! file_get_contents(resource_path('css/admin/notifications/notifications.css')) !!}</style>
<script>{!! file_get_contents(resource_path('js/admin/notifications/notifications.js')) !!}</script>

<style>{!! file_get_contents(resource_path('css/admin/components/search.css')) !!}</style>
