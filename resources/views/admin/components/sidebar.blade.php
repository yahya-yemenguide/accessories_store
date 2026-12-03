@php($adminSections = ['dashboard'=>['grid-1x2-fill','لوحة القيادة'],'store'=>['gem','إدارة المتجر'],'sales'=>['bag-check','المبيعات والطلبات'],'customers'=>['people','إدارة العميلات'],'marketing'=>['megaphone','التسويق والمحتوى'],'system'=>['shield-check','إدارة النظام'],'settings'=>['gear','الإعدادات']])
<aside class="da-sidebar" id="daSidebar" aria-label="قائمة الإدارة">
  <div class="da-brand"><div class="da-mark"><img src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt=""></div><div class="da-brand-type"><strong>دار الكردي</strong><small>للإكسسوارات</small></div><button class="da-icon da-mobile-close" type="button" data-close-menu aria-label="إغلاق القائمة"><i class="bi bi-x-lg"></i></button></div>
  <div class="da-ornament" aria-hidden="true"><span></span>✦<span></span></div>
  <nav class="da-nav" aria-label="الأقسام الرئيسية">
    @foreach($adminSections as $key=>$item)
      <a class="da-link {{ $section === $key ? 'is-active' : '' }}" href="{{ route('admin.preview', ['section'=>$key]) }}" title="{{ $item[1] }}" @if($section === $key) aria-current="page" @endif><span class="da-link-icon"><i class="bi bi-{{ $item[0] }}" aria-hidden="true"></i></span><span class="da-link-label">{{ $item[1] }}</span><i class="bi bi-chevron-left da-arrow" aria-hidden="true"></i></a>
    @endforeach
  </nav>
  <div class="da-sidebar-bottom"><a class="da-link da-return" href="{{ url('/') }}" title="العودة للمتجر"><span class="da-link-icon"><i class="bi bi-shop"></i></span><span class="da-link-label">العودة للمتجر</span><i class="bi bi-arrow-up-left da-arrow"></i></a><div class="da-signature" aria-hidden="true">✧ &nbsp; DAR AL-KURDI &nbsp; ✧</div></div>
</aside>
