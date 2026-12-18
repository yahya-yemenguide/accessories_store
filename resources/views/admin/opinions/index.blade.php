<style>{!! file_get_contents(resource_path('css/admin/opinions/opinions.css')) !!}</style>
<section id="opPanel" data-mark="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" aria-label="آراء العميلات">
    <div class="op-stats" id="opStats"></div>
    <div class="op-tools">
        <div class="op-filters" id="opFilters" aria-label="حالة الرأي">
            <button type="button" data-filter="all" class="is-active">الكل</button><button type="button" data-filter="visible">ظاهرة</button><button type="button" data-filter="hidden">مخفية</button><button type="button" data-filter="pinned">مثبتة</button>
        </div>
        <div class="op-search"><i class="bi bi-search"></i><input id="opSearch" type="search" placeholder="بحث في الآراء" aria-label="بحث في الآراء"><select id="opRating" aria-label="عدد النجوم"><option value="all">كل النجوم</option>@for($n=5;$n>=1;$n--)<option value="{{ $n }}">{{ $n }} ★</option>@endfor</select></div>
    </div>
    <div class="op-track" id="opTrack" tabindex="0" aria-label="آراء العميلات، قابلة للتمرير"></div>
    <div class="op-navigation"><button type="button" id="opPrev" aria-label="الرأي السابق"><i class="bi bi-chevron-right"></i></button><div class="op-ruler" aria-hidden="true"><div id="opJewel"></div></div><span id="opCount" aria-live="polite"></span><button type="button" id="opNext" aria-label="الرأي التالي"><i class="bi bi-chevron-left"></i></button></div>
    <dialog id="opDialog" aria-labelledby="opTitle"><header><span class="op-dialog-medal"><i class="bi bi-gem"></i></span><h2 id="opTitle"></h2><button type="button" data-op-close aria-label="إغلاق">×</button></header><div id="opDialogBody"></div><footer><button type="button" data-op-close>إغلاق</button><button type="button" id="opConfirm" hidden>حذف الرأي</button></footer></dialog>
    <div id="opToast" role="status" hidden></div>
</section>
<script>{!! file_get_contents(resource_path('js/admin/opinions/opinions.js')) !!}</script>
