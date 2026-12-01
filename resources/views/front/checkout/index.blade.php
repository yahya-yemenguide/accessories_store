@extends('layouts.front')
@section('title','إتمام الطلب | دار الكردي')
@section('content')
<section id="dkCheckout" class="dkco" dir="rtl" data-cart="{{ route('front.cart') }}" data-home="{{ url('/') }}" data-images="{{ asset('assets/images/front/products') }}">
<nav class="co-crumb"><a href="{{ route('front.cart') }}">حقيبة التسوق</a> <i class="bi bi-chevron-left"></i> إتمام الطلب</nav>
<div class="co-hero"><div><small>✦ دار الكردي</small><h1>إتمام الطلب</h1><p>خطوات قليلة تفصلكِ عن اختياراتكِ الأنيقة.</p></div><div class="co-art" aria-hidden="true"><div class="co-orbit"></div><div class="co-jewel"><i class="bi bi-shield-check"></i></div><span>✦</span></div></div>
<p class="co-demo">نسخة تجريبية — لا يتم إرسال طلب أو تحويل أموال حقيقي.</p>
<div id="coEmpty" class="co-card" hidden><h2>لا توجد قطع محددة</h2><a class="co-primary" href="{{ route('front.cart') }}">العودة للحقيبة</a></div>
<div class="co-grid" id="coGrid"><div class="co-card co-form-card">
<div class="co-steps" aria-label="مراحل الطلب"><div class="active" data-step="0"><i class="bi bi-geo-alt"></i><span>العنوان</span></div><div data-step="1"><i class="bi bi-wallet2"></i><span>الدفع</span></div><div data-step="2"><i class="bi bi-clipboard-check"></i><span>التأكيد</span></div></div>
<form id="coForm">
<div class="co-stage" data-panel="0"><h2>بيانات التوصيل</h2><div class="co-fields"><label>اسم المستلم<input name="name" autocomplete="name" required maxlength="100"></label><label class="co-phone-field">رقم الهاتف<span class="co-phone-wrap" dir="ltr"><input name="phone" id="coPhone" type="tel" inputmode="numeric" autocomplete="tel-national" required dir="ltr" aria-describedby="coPhoneError"></span><small id="coPhoneError" class="co-phone-error" aria-live="polite"></small></label><label class="co-phone-field">رقم هاتف إضافي (اختياري)<span class="co-phone-wrap" dir="ltr"><input name="phoneAlt" id="coPhoneAlt" type="tel" inputmode="numeric" autocomplete="off" dir="ltr" aria-describedby="coPhoneAltError"></span><small id="coPhoneAltError" class="co-phone-error" aria-live="polite"></small></label><label>المحافظة<select name="governorate" required><option value="">اختاري المحافظة</option>@foreach(['أمانة العاصمة','صنعاء','عدن','تعز','إب','الحديدة','حضرموت','ذمار','لحج','أبين','الضالع','شبوة','مأرب','الجوف','حجة','صعدة','عمران','المحويت','ريمة','البيضاء','المهرة','سقطرى'] as $g)<option>{{ $g }}</option>@endforeach</select></label><label>المدينة / المديرية<input name="city" required maxlength="100"></label><label>الحي والمنطقة<input name="district" required maxlength="100"></label><label>الشارع وأقرب معلم<input name="address" required maxlength="200"></label><label class="co-wide">ملاحظات للمندوب (اختياري)<textarea name="notes" maxlength="300" rows="2"></textarea></label></div><div class="co-hint"><i class="bi bi-truck"></i> توفر التوصيل ورسومه يحتاجان إلى اعتماد المتجر.</div></div>
<div class="co-stage" data-panel="1" hidden><h2>طريقة الدفع</h2><p class="co-muted">اختاري المحفظة الإلكترونية المناسبة.</p><div class="co-wallets">@foreach(['جيب'=>'wallet2','جوالي'=>'phone','ون كاش'=>'cash-stack'] as $wallet=>$icon)<label class="co-wallet"><input type="radio" name="wallet" value="{{ $wallet }}" required><span class="co-wallet-icon"><i class="bi bi-{{ $icon }}"></i></span><strong>{{ $wallet }}</strong><span class="co-radio"></span></label>@endforeach</div><div class="co-hint"><i class="bi bi-info-circle"></i> لم تُربط حسابات المحافظ بعد. لا تحولي أي مبلغ خلال التجربة.</div></div>
<div class="co-stage" data-panel="2" hidden><h2>مراجعة الطلب</h2><div id="coReview" class="co-review"></div><div class="co-hint">رسوم التوصيل غير محددة. التأكيد هنا محاكاة فقط.</div></div>
<div class="co-actions"><button type="button" id="coBack" class="co-secondary">رجوع</button><button type="submit" id="coNext" class="co-primary">متابعة <i class="bi bi-arrow-left"></i></button></div><p id="coStatus" role="status" class="co-muted"></p>
</form></div>
<aside class="co-card co-summary"><h2><i class="bi bi-receipt"></i> ملخص الطلب</h2><div id="coItems"></div><div class="co-line"><span>عدد القطع</span><b id="coCount"></b></div><div class="co-line"><span>قيمة المنتجات بعد الخصومات</span><b id="coSubtotal"></b></div><div class="co-line"><span>التوصيل</span><small>غير محدد</small></div><div class="co-total"><span>الإجمالي قبل التوصيل</span><strong id="coTotal"></strong></div><a class="co-edit" href="{{ route('front.cart') }}">تعديل الحقيبة <i class="bi bi-arrow-left"></i></a></aside></div>
<div class="co-card co-success" id="coSuccess" hidden><div class="co-jewel"><i class="bi bi-check-lg"></i></div><h2>اكتملت تجربة الطلب بنجاح</h2><p>لم يتم إنشاء طلب حقيقي أو دفع مبلغ. بقيت قطعكِ في الحقيبة.</p><a class="co-primary" href="{{ route('front.cart') }}">العودة للحقيبة</a></div>
</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@23.0.4/build/css/intlTelInput.css">
@foreach(['checkout.css' => 'checkout/checkout.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@23.0.4/build/js/intlTelInput.min.js"></script>
@foreach(['checkout.js' => 'checkout/checkout.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
