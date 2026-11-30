<label class="dks-row"><span>اللغة</span><select data-pref="language"><option value="ar">العربية</option><option value="en">English</option></select></label>
<label class="dks-row"><span>الدولة</span><select data-pref="country"><option value="YE">اليمن</option><option value="SA">السعودية</option><option value="US">الولايات المتحدة</option><option value="other">أخرى</option></select></label>
<h3 class="dks-label">عملة العرض</h3>
<div class="dks-currencies" role="radiogroup" aria-label="عملة العرض">
@foreach(['YER-SAN'=>['🇾🇪','الريال اليمني','صرف صنعاء'],'YER-ADE'=>['🇾🇪','الريال اليمني','صرف عدن'],'SAR'=>['🇸🇦','الريال السعودي','SAR'],'USD'=>['🇺🇸','الدولار الأمريكي','USD']] as $key=>$currency)
<label class="dks-currency"><span class="dks-flag">{{ $currency[0] }}</span><span><strong>{{ $currency[1] }}</strong><small>{{ $currency[2] }}</small></span><input type="radio" name="dkCurrency" data-pref="currency" value="{{ $key }}"></label>
@endforeach
</div>
<label class="dks-row"><span>طريقة عرض الأرقام</span><select data-pref="digits"><option value="arab">١٢٣٤٥</option><option value="latn">12345</option></select></label>
