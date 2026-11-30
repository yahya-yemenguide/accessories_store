<label class="dks-row"><span>ملفات تعريف الارتباط الاختيارية</span><input type="checkbox" class="dks-switch" data-pref="cookies"></label>
<label class="dks-row"><span>تخصيص اقتراحات المنتجات</span><input type="checkbox" class="dks-switch" data-pref="personalize"></label>
@foreach(['clearHistory'=>['clock-history','مسح سجل التصفح'],'export'=>['download','تنزيل بيانات الحساب'],'delete'=>['trash3','حذف الحساب']] as $key=>$item)
<button type="button" class="dks-row dks-action {{ $key==='delete'?'dks-danger':'' }}" data-action="{{ $key }}"><i class="bi bi-{{ $item[0] }}"></i><span>{{ $item[1] }}</span><i class="bi bi-chevron-left"></i></button>
@endforeach
