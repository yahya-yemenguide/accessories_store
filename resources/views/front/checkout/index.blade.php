@extends('layouts.front')
@section('title','إتمام الطلب | دار الكردي')
@section('content')
<section id="dkCheckout" class="dkco" dir="rtl" data-cart="{{ route('front.cart') }}" data-home="{{ url('/') }}" data-success="{{ route('front.order.success') }}" data-profile="{{ route('front.customer.panel',['section'=>'profile']) }}" data-images="{{ asset('assets/images/front/products') }}">
<nav class="co-crumb"><a href="{{ route('front.cart') }}">حقيبة التسوق</a> <i class="bi bi-chevron-left"></i> إتمام الطلب</nav>
<div class="co-hero"><div><small>✦ دار الكردي</small><h1>إتمام الطلب</h1><p>خطوات قليلة تفصلكِ عن اختياراتكِ الأنيقة.</p></div><div class="co-art" aria-hidden="true"><div class="co-orbit"></div><div class="co-jewel"><i class="bi bi-shield-check"></i></div><span>✦</span></div></div>
<p class="co-demo">نسخة تجريبية — لا يتم إرسال طلب أو تحويل أموال حقيقي.</p>
<div id="coEmpty" class="co-card" hidden><h2>لا توجد قطع محددة</h2><a class="co-primary" href="{{ route('front.cart') }}">العودة للحقيبة</a></div>
<div class="co-grid" id="coGrid"><div class="co-card co-form-card">
<div class="co-progress-head"><span id="coStepNumber">الخطوة 1 من 6</span><span id="coStepName">طريقة الاستلام</span></div>
<div class="co-progress" aria-hidden="true"><span id="coProgress"></span></div>
<div class="co-steps co-steps-six" aria-label="مراحل الطلب">
@foreach([['truck','الاستلام'],['geo-alt','العنوان'],['calendar3','الموعد'],['chat-square-text','الملاحظات'],['wallet2','الدفع'],['clipboard-check','المراجعة']] as $i => $stage)
<div data-step="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}"><i class="bi bi-{{ $stage[0] }}"></i><span>{{ $stage[1] }}</span></div>
@endforeach
</div>
<form id="coForm" novalidate>
<section class="co-stage" data-panel="0"><h2>كيف تفضلين استلام طلبكِ؟</h2><div class="co-wallets">
<label class="co-wallet co-choice"><input type="radio" name="deliveryMethod" value="delivery" required><span class="co-wallet-icon"><i class="bi bi-truck"></i></span><span class="co-choice-text"><strong>التوصيل إلى عنوانكِ</strong><small>رسوم التوصيل 500 ر.ي</small></span><span class="co-radio"></span></label>
<label class="co-wallet co-choice"><input type="radio" name="deliveryMethod" value="pickup"><span class="co-wallet-icon"><i class="bi bi-shop"></i></span><span class="co-choice-text"><strong>الاستلام من المتجر</strong><small>مجانًا — بدون رسوم توصيل</small></span><span class="co-radio"></span></label>
</div></section>
<section class="co-stage" data-panel="1" hidden><h2 id="coAddressTitle">بيانات المستلمة والعنوان</h2><div class="co-profile-notice" id="coProfileNotice" hidden><i class="bi bi-person-circle"></i><div><strong>بيانات الحساب غير مكتملة</strong><p>يمكنكِ متابعة الطلب التجريبي الآن. ستُربط بيانات الملف الشخصي بالحساب عند تفعيل النظام الفعلي.</p><a class="co-secondary" href="{{ route('front.customer.panel',['section'=>'profile']) }}">الملف الشخصي</a></div></div>
<div id="coAddressSection"><div class="co-divider"></div><h3 class="co-subheading">عنوان التوصيل</h3><div id="coSavedWrap" hidden><div class="co-fields"><label class="co-wide">اختاري عنوانًا محفوظًا<select id="coSaved" name="savedAddress"></select></label></div><div id="coAddressPreview" class="co-address-preview" hidden></div></div>
<div id="coNewAddress"><div class="co-fields"><label>المحافظة<select name="governorate" required><option value="">اختاري المحافظة</option>@foreach(['أمانة العاصمة','صنعاء','عدن','تعز','إب','الحديدة','حضرموت','ذمار','لحج','أبين','الضالع','شبوة','مأرب','الجوف','حجة','صعدة','عمران','المحويت','ريمة','البيضاء','المهرة','سقطرى'] as $g)<option>{{ $g }}</option>@endforeach</select></label><label>المدينة / المديرية<input name="city" required maxlength="100"></label><label>الحي والمنطقة<input name="district" required maxlength="100"></label><label>تسمية العنوان<input name="label" maxlength="40" placeholder="المنزل أو العمل"></label><label>الشارع<input name="street" maxlength="100"></label><label>أقرب معلم<input name="landmark" maxlength="100"></label><label class="co-wide">تفاصيل إضافية (اختياري)<textarea name="addressExtra" maxlength="180" rows="2" placeholder="رقم المنزل، المبنى أو الطابق"></textarea></label></div><label class="co-check"><input type="checkbox" name="saveAddress"> حفظ العنوان ضمن عناويني</label></div></div>
<div id="coPickupNote" class="co-hint" hidden><i class="bi bi-shop"></i> سيحدد المتجر نقطة الاستلام عند تأكيد الطلب. لا حاجة لعنوان توصيل.</div></section>
<section class="co-stage" data-panel="2" hidden><h2>اختاري موعدكِ المناسب</h2><div class="co-wallets co-time-mode"><label class="co-wallet co-choice"><input type="radio" name="scheduleMode" value="asap" checked><span class="co-wallet-icon"><i class="bi bi-lightning-charge"></i></span><span class="co-choice-text"><strong>أقرب موعد متاح</strong><small>يتواصل المتجر معكِ لتأكيد الموعد</small></span><span class="co-radio"></span></label><label class="co-wallet co-choice"><input type="radio" name="scheduleMode" value="custom"><span class="co-wallet-icon"><i class="bi bi-calendar-heart"></i></span><span class="co-choice-text"><strong>تحديد موعد بنفسي</strong><small>اختاري اليوم والساعة التي تناسبكِ</small></span><span class="co-radio"></span></label></div><div id="coCustomSchedule" class="co-date-card" hidden><div class="co-fields"><label>التاريخ<input type="date" name="requestedDate" id="coDate" required></label><label>الساعة<input type="time" name="requestedTime" id="coTime" required></label></div><div class="co-date-preview" id="coDatePreview" aria-live="polite"></div></div><div class="co-hint"><i class="bi bi-clock"></i> الموعد الذي تختارينه مفضل، ويصبح مؤكدًا بعد موافقة المتجر.</div></section>
<section class="co-stage" data-panel="3" hidden><h2>ملاحظات الطلب</h2><div class="co-fields"><label class="co-wide">ملاحظات خاصة (اختياري)<textarea name="notes" maxlength="300" rows="4" placeholder="أي تعليمات ترغبين بإضافتها لطلبكِ"></textarea></label></div></section>
<section class="co-stage co-royal-pay" data-panel="4" hidden><h2>طريقة الدفع</h2>
<div class="co-pay-methods">
<label class="co-wallet co-pay-method"><input type="radio" name="payMode" value="cash" required><span class="co-pay-emblem"><i class="bi bi-cash-stack"></i></span><span class="co-radio"></span><strong>الدفع عند الاستلام</strong><small>ادفعي عند استلام طلبكِ</small></label>
<label class="co-wallet co-pay-method"><input type="radio" name="payMode" value="transfer"><span class="co-pay-emblem"><i class="bi bi-wallet2"></i></span><span class="co-radio"></span><strong>المحافظ الإلكترونية</strong><small>تحويل المبلغ وإرفاق الإشعار</small></label>
</div>
<div id="coTransfer" hidden class="co-pay-transfer"><h3 class="co-subheading">محفظة الاستقبال</h3><div class="co-pay-wallet-grid">
@foreach(['جيب'=>'wallet2','جوالي'=>'phone','ون كاش'=>'cash-coin'] as $wallet=>$icon)
<label class="co-wallet co-pay-wallet"><input type="radio" name="wallet" value="{{ $wallet }}"><span class="co-pay-emblem"><i class="bi bi-{{ $icon }}"></i></span><strong>{{ $wallet }}</strong><span class="co-radio"></span></label>
@endforeach</div>
<div id="coWalletDetails" hidden>
<div class="co-pay-details co-pay-ticket"><div class="co-ticket-top"><span><i class="bi bi-gem"></i> دار الكردي</span><i class="bi bi-shield-lock"></i></div><div class="co-pay-amount"><small>المبلغ المطلوب تحويله</small><strong id="coTransferAmount"></strong></div><div class="co-ticket-bottom"><div class="co-pay-line"><span>اسم المستفيد</span><strong>مستفيد تجريبي</strong></div><div class="co-pay-line"><span>رقم المحفظة</span><strong dir="ltr" id="coWalletNumber">000000000</strong><button type="button" id="coCopyWallet" class="co-secondary"><i class="bi bi-copy"></i> نسخ</button></div><small id="coCopyStatus" role="status"></small></div></div><div class="co-hint"><i class="bi bi-info-circle"></i> بيانات اختبار فقط — لا تحولي أموالًا إلى هذا الرقم.</div>
<div class="co-proof-section"><h3 class="co-subheading">إثبات التحويل</h3><div class="co-fields co-proof-fields"><label class="co-wide">الرقم المرجعي للحوالة<input name="transferReference" maxlength="80" autocomplete="off" placeholder="رقم العملية في إشعار التحويل"></label></div>
<div class="co-upload-shell"><label class="co-proof-upload" for="coProof"><input type="file" id="coProof" name="paymentProof" accept="image/jpeg,image/png,image/webp"><span class="co-upload-emblem"><i class="bi bi-file-earmark-image"></i><i class="bi bi-plus-lg"></i></span><strong>إرفاق إشعار التحويل</strong><span class="co-upload-cta"><i class="bi bi-cloud-arrow-up"></i> اختيار صورة</span><small>JPG · PNG · WEBP — حتى 5 ميجابايت</small></label><div id="coProofPreview" class="co-proof-preview" hidden><img id="coProofImage" alt="معاينة إشعار التحويل"><div class="co-proof-meta"><strong><i class="bi bi-check-circle"></i> تم اختيار الصورة</strong><span id="coProofName"></span></div><button type="button" id="coRemoveProof" class="co-secondary" aria-label="حذف إشعار التحويل"><i class="bi bi-trash3"></i></button></div></div>
<label class="co-check co-pay-confirm"><input type="checkbox" name="transferConfirmed"> تأكدت من بيانات التحويل والمبلغ في هذه التجربة</label></div></div></div></section>
<section class="co-stage" data-panel="5" hidden><h2>مراجعة الطلب</h2><div id="coReview" class="co-review"></div><div id="coReviewHint" class="co-hint"></div></section>
<div class="co-compact-total" aria-live="polite"><span id="coCompactLabel">الإجمالي قبل التوصيل</span><strong id="coCompactTotal"></strong></div><div class="co-actions"><button type="button" id="coBack" class="co-secondary">رجوع</button><button type="submit" id="coNext" class="co-primary">متابعة <i class="bi bi-arrow-left"></i></button></div><p id="coStatus" role="status" class="co-muted"></p>
</form></div>
<aside class="co-card co-summary"><h2><i class="bi bi-receipt"></i> ملخص الطلب</h2><div id="coItems"></div><div class="co-line"><span>عدد القطع</span><b id="coCount"></b></div><div class="co-line"><span>قيمة المنتجات بعد الخصومات</span><b id="coSubtotal"></b></div><div class="co-line"><span>التوصيل</span><small id="coFee">يحدد لاحقًا</small></div><div class="co-total"><span id="coTotalLabel">الإجمالي قبل التوصيل</span><strong id="coTotal"></strong></div><a class="co-edit" href="{{ route('front.cart') }}">تعديل الحقيبة <i class="bi bi-arrow-left"></i></a></aside></div>
<div class="co-card co-success" id="coSuccess" hidden><div class="co-jewel"><i class="bi bi-check-lg"></i></div><h2>اكتملت تجربة الطلب بنجاح</h2><p>لم يتم إنشاء طلب حقيقي أو دفع مبلغ. بقيت قطعكِ في الحقيبة.</p><a class="co-primary" href="{{ route('front.cart') }}">العودة للحقيبة</a></div>
</section>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
@foreach(['checkout.css' => 'checkout/checkout.css','footer.css' => 'home/footer.css'] as $file => $filePath)<style>{!! file_get_contents(resource_path('css/front/'.$filePath)) !!}</style>@endforeach
@endpush
@push('scripts')
@foreach(['checkout.js' => 'checkout/checkout.js','footer.js' => 'home/footer.js'] as $file => $filePath)<script>{!! file_get_contents(resource_path('js/front/'.$filePath)) !!}</script>@endforeach
@endpush
