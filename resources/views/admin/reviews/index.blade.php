<style>{!! file_get_contents(resource_path('css/admin/reviews/reviews.css')) !!}</style>
<section id="rvPanel" data-assets="{{ asset('assets/images/front') }}">
 <div class="rv-types" id="rvTypes"><button type="button" data-type="all" class="active">الكل</button><button type="button" data-type="store">آراء المتجر</button><button type="button" data-type="product">المنتجات</button></div>
 <button type="button" id="rvOpen" class="rv-summary" aria-expanded="false" aria-controls="rvSheet"><div id="rvScore" class="rv-score"></div><div id="rvDist" class="rv-dist"></div><span class="rv-open-label">عرض التقييمات والتعليقات <i class="bi bi-chevron-down"></i></span></button>
 <div id="rvSheet" hidden><button type="button" id="rvBackdrop" aria-label="إغلاق"></button><section class="rv-frame" role="region" aria-label="التقييمات والتعليقات">
 <header class="rv-head"><div><small id="rvCount"></small><h2>التقييمات والتعليقات</h2></div><button type="button" id="rvClose" aria-label="إغلاق">×</button></header>
 <div class="rv-scroll"><div id="rvStars" class="rv-stars-filter"></div><div id="rvList" class="rv-list"></div></div>
 <form id="rvComposer"><div class="rv-target"><span id="rvTarget">اختاري تعليقًا للرد عليه</span><button type="button" id="rvCancel" hidden>إلغاء</button></div><div id="rvPreview" hidden><img alt="معاينة الصورة"><button type="button" id="rvRemovePhoto" aria-label="إزالة الصورة">×</button></div><div class="rv-compose-row"><button type="button" id="rvEmoji" aria-label="إيموجي"><i class="bi bi-emoji-smile"></i></button><input type="text" id="rvText" maxlength="1000" placeholder="اكتبي ردك..." aria-label="الرد"><button type="button" id="rvAttach" aria-label="إرفاق صورة"><i class="bi bi-image"></i></button><input type="file" id="rvFile" accept="image/jpeg,image/png,image/webp" hidden><button type="submit" class="rv-send">نشر <i class="bi bi-send-fill"></i></button></div><div id="rvEmojis" hidden><emoji-picker></emoji-picker><div id="rvFallback"></div></div><small id="rvError" role="alert"></small></form>
 </section></div>
 <dialog id="rvConfirm" aria-labelledby="rvConfirmTitle"><h3 id="rvConfirmTitle"></h3><p id="rvConfirmDescription"></p><blockquote id="rvConfirmText"></blockquote><div class="rv-confirm-actions"><button type="button" id="rvConfirmCancel">إلغاء</button><button type="button" id="rvConfirmYes">حذف</button></div></dialog>
 <dialog id="rvPhoto"><button type="button" aria-label="إغلاق الصورة">×</button><img alt="الصورة المرفقة"></dialog><div id="rvToast" role="status" hidden></div>
</section>
<script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@1/index.js"></script>
<script>{!! file_get_contents(resource_path('js/admin/reviews/reviews.js')) !!}</script>
