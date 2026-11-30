<div class="dks-notification-list">
@foreach(['orders'=>['box-seam','تحديثات الطلبات',true],'offers'=>['gift','العروض والخصومات',false],'newProducts'=>['stars','المنتجات الجديدة',false],'messages'=>['chat-dots','رسائل المتجر',true]] as $key=>$item)
<label class="dks-row dks-notification"><span class="dks-notification-icon"><i class="bi bi-{{ $item[0] }}" aria-hidden="true"></i></span><span class="dks-notification-name">{{ $item[1] }}@if($item[2])<small>مفعّل دائمًا</small>@endif</span><input type="checkbox" class="dks-switch" aria-label="{{ $item[1] }}" @if($item[2]) checked disabled @else data-pref="{{ $key }}" @endif></label>
@endforeach
</div>
