<h3 class="dks-label">نوع الإشعار</h3>
@foreach(['offers'=>'العروض والتخفيضات','newProducts'=>'المنتجات الجديدة','priceDrops'=>'انخفاض أسعار المفضلة','restock'=>'عودة المنتجات للمخزون','messages'=>'رسائل المتجر'] as $key=>$label)
<label class="dks-row"><span>{{ $label }}</span><input type="checkbox" class="dks-switch" data-pref="{{ $key }}"></label>
@endforeach
<div class="dks-row"><span>تحديثات الطلبات والأمان</span><span class="dks-muted">أساسية</span></div>
<h3 class="dks-label">قنوات الإشعارات الاختيارية</h3>
<label class="dks-row"><span>البريد الإلكتروني</span><input type="checkbox" class="dks-switch" data-pref="emailNotify"></label>
<label class="dks-row"><span>المتصفح</span><input type="checkbox" class="dks-switch" data-pref="browserNotify"></label>
