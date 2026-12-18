<h3 class="dks-label">لغة المتجر</h3>
<div class="dks-languages" role="radiogroup" aria-label="لغة المتجر">
<label class="dks-language"><input type="radio" name="dkLanguage" value="ar" checked><span class="dks-language-emblem" aria-hidden="true">ع</span><strong lang="ar">العربية</strong><i class="bi bi-check-circle-fill dks-language-check" aria-hidden="true"></i></label>
<label class="dks-language" style="opacity:.65;cursor:not-allowed"><input type="radio" name="dkLanguage" value="en" disabled><span class="dks-language-emblem" aria-hidden="true">A</span><strong lang="en">English <small lang="ar">(لاحقًا)</small></strong></label>
</div>
<h3 class="dks-label">عملة العرض</h3>
<div class="dks-currencies" role="radiogroup" aria-label="عملة العرض">
@foreach(['YER-SAN'=>['🇾🇪','الريال اليمني','صرف صنعاء'],'YER-ADE'=>['🇾🇪','الريال اليمني','صرف عدن'],'SAR'=>['🇸🇦','الريال السعودي','SAR'],'USD'=>['🇺🇸','الدولار الأمريكي','USD']] as $key=>$currency)
<label class="dks-currency"><span class="dks-flag">{{ $currency[0] }}</span><span><strong>{{ $currency[1] }}</strong><small>{{ $currency[2] }}</small></span><input type="radio" name="dkCurrency" data-pref="currency" value="{{ $key }}"></label>
@endforeach
</div>
<label class="dks-row"><span>طريقة عرض الأرقام</span><select data-pref="digits"><option value="arab">١٢٣٤٥</option><option value="latn">12345</option></select></label>

<small data-dar-currency-note role="status"></small>
