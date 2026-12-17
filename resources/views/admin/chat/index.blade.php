<style>{!! file_get_contents(resource_path('css/admin/chat/chat.css')) !!}</style>
<section id="rvChat" hidden data-assets="{{ asset('assets/images/front') }}" dir="rtl">
<style>{!! file_get_contents(resource_path('css/admin/chat/contact-messages.css')) !!}</style>
<nav class="dkm-switch" aria-label="قنوات التواصل"><button type="button" data-dkm-view="chat" aria-pressed="true"><i class="bi bi-chat-dots"></i> المحادثات</button><button type="button" data-dkm-view="messages" aria-pressed="false"><i class="bi bi-envelope-heart"></i> رسائل التواصل <span id="dkmNew" hidden></span></button></nav>
<div id="dkmChatPane"><div class="ac-shell" id="acShell">
<aside class="ac-inbox"><header class="ac-inbox-head"><span class="ac-medal"><i class="bi bi-chat-dots-fill"></i></span><div><h2>المحادثات</h2><small id="acUnread"></small></div><button type="button" id="acSettings" title="الأسئلة السريعة والردود الجاهزة" aria-label="إعدادات المحادثات"><i class="bi bi-gear"></i></button></header>
<label class="ac-search"><i class="bi bi-search"></i><input id="acSearch" type="search" placeholder="بحث في المحادثات"></label><div id="acFilters" class="ac-filters"></div><div id="acList" class="ac-list"></div></aside>
<div class="ac-room" id="acRoom"><div class="ac-empty" id="acEmpty"><img src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt="دار الكردي"><strong>اختاري محادثة</strong></div><div class="ac-conversation" id="acConversation" hidden>
<header class="ac-head"><button id="acBack" type="button" aria-label="العودة"><i class="bi bi-arrow-right"></i></button><span class="ac-avatar" id="acAvatar"></span><div class="ac-person"><strong id="acName"></strong><small id="acState"></small></div><button type="button" id="acOrders" aria-label="بيانات العميلة وطلباتها"><i class="bi bi-box-seam"></i></button><button type="button" id="acMore" aria-label="خيارات المحادثة"><i class="bi bi-three-dots-vertical"></i></button></header>
<div class="ac-stream" id="acStream" role="log"><div class="ac-watermark"><img src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt=""><strong>دار الكردي</strong><small>للإكسسوارات</small></div><div id="acMessages"></div></div>
<div class="ac-compose"><div id="acTarget" hidden><span></span><button type="button" id="acCancel" aria-label="إلغاء">×</button></div><div id="acPreview" hidden><img alt="معاينة"><button type="button" id="acRemoveImage" aria-label="إزالة الصورة">×</button></div><div class="ac-ready" id="acReady" hidden></div><div class="ac-emoji" id="acEmoji" hidden><emoji-picker locale="ar"></emoji-picker><div id="acFallback"></div></div><form id="acForm"><button type="button" id="acEmojiBtn" aria-label="إيموجي"><i class="bi bi-emoji-smile"></i></button><button type="button" id="acAttach" aria-label="إرفاق صورة"><i class="bi bi-image"></i></button><input type="file" id="acFile" accept="image/jpeg,image/png,image/webp,image/gif" hidden><textarea id="acText" rows="1" maxlength="2000" placeholder="اكتبي رسالة…" aria-label="الرسالة"></textarea><button type="button" id="acReadyBtn" aria-label="ردود جاهزة"><i class="bi bi-lightning-charge"></i></button><button type="submit" class="ac-send" aria-label="إرسال"><i class="bi bi-send-fill"></i></button></form><small id="acError" role="status"></small></div>
</div></div></div>
<div id="acMenu" class="ac-menu" hidden></div>
<dialog id="acDialog" class="ac-dialog"><header><h3 id="acDialogTitle"></h3><button type="button" id="acDialogClose" aria-label="إغلاق">×</button></header><div id="acDialogBody"></div></dialog>
<dialog id="acConfirm" class="ac-dialog"><header><h3>تأكيد الحذف</h3></header><p id="acConfirmText"></p><footer><button type="button" id="acNo">إلغاء</button><button type="button" id="acYes" class="ac-danger">حذف</button></footer></dialog>
<dialog id="acPhoto" class="ac-dialog ac-photo"><button type="button" aria-label="إغلاق">×</button><img alt="الصورة المرفقة"></dialog>
</div>
@include('admin.chat.contact-messages')
</section>
<script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@1/index.js"></script>
<script>{!! file_get_contents(resource_path('js/admin/chat/chat.js')) !!}</script>

<script>{!! file_get_contents(resource_path('js/admin/chat/contact-messages.js')) !!}</script>
