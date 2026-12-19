<style>{!! file_get_contents(resource_path('css/front/notifications/notifications.css')) !!}</style>
<dialog id="dknQuick" class="dkn-dialog" aria-labelledby="dknQuickTitle" hidden>
 <div class="dkn" data-dkn="quick" dir="rtl" data-api="{{ route('front.notifications.state') }}" data-mark="{{ route('front.notifications.read') }}" data-orders="{{ route('front.customer.panel',['section'=>'orders']) }}" data-chat="{{ route('front.customer.panel',['section'=>'chat']) }}" data-offers="{{ url('/') }}#akOffers" data-products="{{ route('front.products') }}">
  <header class="dkn-head"><span class="dkn-medal"><i class="bi bi-bell"></i></span><h2 id="dknQuickTitle">الإشعارات</h2><span class="dkn-new" data-dkn-total></span><button type="button" class="dkn-close" data-dkn-close aria-label="إغلاق"><i class="bi bi-x-lg"></i></button></header>
  <div class="dkn-tools"><div class="dkn-filters"><button type="button" data-dkn-filter="all" aria-pressed="true">الكل</button><button type="button" data-dkn-filter="unread" aria-pressed="false">غير المقروءة</button></div><button type="button" class="dkn-mark" data-dkn-all><i class="bi bi-check2-all"></i> قراءة الكل</button></div>
  <div class="dkn-list" data-dkn-list></div><div class="dkn-status" role="status" data-dkn-status></div>
  <a class="dkn-more" href="{{ url('customer/notifications') }}">عرض جميع الإشعارات <i class="bi bi-arrow-left"></i></a>
 </div>
</dialog>
<script>{!! file_get_contents(resource_path('js/front/notifications/notifications.js')) !!}</script>
