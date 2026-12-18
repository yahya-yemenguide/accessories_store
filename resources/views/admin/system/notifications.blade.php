<style>{!! file_get_contents(resource_path('css/admin/system/notifications.css')) !!}</style>
<section data-system-panel="2" hidden id="dnNotifications" dir="rtl">
<form id="dnForm">
@foreach([
['admin','إشعارات الإدارة','shield-check',[['orders','الطلبات الجديدة','bag-check'],['payments','التحويلات المالية الجديدة','wallet2'],['stock','انخفاض المخزون ونفاد المنتجات','boxes'],['returns','طلبات الاستبدال والاسترجاع','arrow-left-right'],['messages','الرسائل الجديدة','chat-dots'],['reviews','التقييمات والتعليقات الجديدة','star']]]
] as $group)
<section class="dn-panel"><header class="dn-heading"><span class="dn-medal"><i class="bi bi-{{ $group[2] }}"></i></span><h2>{{ $group[1] }}</h2><small data-dn-count="{{ $group[0] }}"></small></header>
<div class="dn-grid">@foreach($group[3] as $item)<label class="dn-tile"><span class="dn-icon"><i class="bi bi-{{ $item[2] }}"></i></span><span class="dn-name">{{ $item[1] }}</span><span class="dn-switch"><input type="checkbox" role="switch" name="{{ $group[0] }}.{{ $item[0] }}" checked><span class="dn-switch-track"></span></span></label>@endforeach</div></section>
@endforeach
<details class="ds-identity-fold"><summary><span class="ds-identity-medal"><i class="bi bi-chat-text"></i></span><strong>نصوص الإشعارات</strong><i class="bi bi-chevron-down ds-identity-arrow"></i></summary><div class="ds-fields" id="dnTemplates"></div></details>
<footer class="dn-footer"><span id="dnStatus" role="status" aria-live="polite"></span><button class="ds-gold dn-save" type="submit"><i class="bi bi-check2-circle"></i> حفظ التعديلات</button></footer>
</form></section>
<script>{!! file_get_contents(resource_path('js/admin/system/notifications.js')) !!}</script>
