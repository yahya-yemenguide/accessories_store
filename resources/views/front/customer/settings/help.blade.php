@foreach(['faq'=>['question-circle','الأسئلة الشائعة'],'privacy'=>['shield','سياسة الخصوصية'],'terms'=>['file-text','الشروط والأحكام'],'shipping'=>['truck','سياسة الشحن والتوصيل'],'returns'=>['arrow-repeat','سياسة الاستبدال والاسترجاع'],'about'=>['gem','من نحن']] as $key=>$item)
<a class="dks-row dks-action" href="{{ route('front.info',['section'=>$key]) }}"><i class="bi bi-{{ $item[0] }}"></i><span>{{ $item[1] }}</span><i class="bi bi-chevron-left"></i></a>
@endforeach
<button class="dks-row dks-action" type="button" data-action="support"><i class="bi bi-chat-dots"></i><span>خدمة العملاء</span><i class="bi bi-chevron-left"></i></button>
<button class="dks-row dks-action" type="button" data-action="report"><i class="bi bi-flag"></i><span>الإبلاغ عن مشكلة</span><i class="bi bi-chevron-left"></i></button>
