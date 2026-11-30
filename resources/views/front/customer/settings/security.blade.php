@foreach(['password'=>['key','تغيير كلمة المرور'],'email'=>['envelope','تغيير البريد الإلكتروني'],'2fa'=>['shield-check','المصادقة الثنائية'],'devices'=>['phone','الأجهزة المتصلة'],'history'=>['clock-history','سجل تسجيل الدخول'],'sessions'=>['box-arrow-right','تسجيل الخروج من الأجهزة الأخرى']] as $key=>$item)
<button class="dks-row dks-action" type="button" data-action="{{ $key }}"><i class="bi bi-{{ $item[0] }}"></i><span>{{ $item[1] }}</span><i class="bi bi-chevron-left"></i></button>
@endforeach
