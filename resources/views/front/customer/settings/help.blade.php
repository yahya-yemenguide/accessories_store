@foreach(['faq'=>['question-circle','الأسئلة الشائعة'],'support'=>['chat-dots','خدمة العملاء'],'report'=>['flag','الإبلاغ عن مشكلة'],'privacyPolicy'=>['shield','سياسة الخصوصية'],'terms'=>['file-text','الشروط والأحكام'],'shipping'=>['truck','سياسة الشحن والتوصيل'],'returns'=>['arrow-repeat','سياسة الاستبدال والاسترجاع']] as $key=>$item)
<button class="dks-row dks-action" type="button" data-action="{{ $key }}"><i class="bi bi-{{ $item[0] }}"></i><span>{{ $item[1] }}</span><i class="bi bi-chevron-left"></i></button>
@endforeach
