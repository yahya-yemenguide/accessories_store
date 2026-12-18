@foreach(['faq'=>['question-circle','الأسئلة الشائعة'],'privacy'=>['shield','سياسة الخصوصية'],'terms'=>['file-text','الشروط والأحكام'],'shipping'=>['truck','سياسة الشحن والتوصيل'],'returns'=>['arrow-repeat','سياسة الاستبدال والاسترجاع'],'about'=>['gem','من نحن']] as $key=>$item)
<a class="dks-row dks-action" href="{{ route('front.info',['section'=>$key]) }}"><i class="bi bi-{{ $item[0] }}"></i><span>{{ $item[1] }}</span><i class="bi bi-chevron-left"></i></a>
@endforeach
<a class="dks-row dks-action" href="{{ route('front.customer.panel',['section'=>'chat']) }}"><i class="bi bi-chat-dots"></i><span>خدمة العملاء والإبلاغ عن مشكلة</span><i class="bi bi-chevron-left"></i></a>

