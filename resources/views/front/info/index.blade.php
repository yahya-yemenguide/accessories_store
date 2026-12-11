@extends('layouts.front')
@section('title','دار الكردي | معلومات المتجر')
@section('content')
@php($sections = ['about'=>['gem','من نحن'],'faq'=>['question-circle','الأسئلة الشائعة'],'privacy'=>['shield-check','سياسة الخصوصية'],'terms'=>['file-earmark-text','الشروط والأحكام'],'shipping'=>['truck','الشحن والتوصيل'],'returns'=>['arrow-repeat','الاستبدال والاسترجاع']])
<main class="dki" dir="rtl">
<header class="dki-hero"><span class="dki-glint" aria-hidden="true"></span><i class="bi bi-gem dki-jewel dki-jewel--a" aria-hidden="true"></i><i class="bi bi-stars dki-jewel dki-jewel--b" aria-hidden="true"></i><div class="dki-mark"><img src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt="دار الكردي"></div><h1>دار الكردي</h1><p>أناقة تليق بذوقك</p><span aria-hidden="true">✧ ─── ✦ ─── ✧</span></header>
<nav class="dki-tabs" aria-label="معلومات المتجر">
@foreach($sections as $key=>$item)
<a href="{{ route('front.info',['section'=>$key]) }}" @if($section===$key) aria-current="page" @endif><i class="bi bi-{{ $item[0] }}" aria-hidden="true"></i><span>{{ $item[1] }}</span></a>
@endforeach
</nav>
<article class="dki-content" data-store-page="{{ $section }}"><header><span class="dki-medal"><i class="bi bi-{{ $sections[$section][0] }}"></i></span><h2>{{ $sections[$section][1] }}</h2></header>
@switch($section)
@case('about')
<p>دار الكردي للإكسسوارات، وجهتك لاختيار القطع الأنيقة التي تعكس ذوقك وتكمّل إطلالتك.</p><div class="dki-values"><div><i class="bi bi-gem"></i><h3>أناقة التفاصيل</h3><p>تشكيلات متنوعة لكل إطلالة.</p></div><div><i class="bi bi-heart"></i><h3>اختيارك الخاص</h3><p>احتفظي بقطعك المفضلة واكتشفي الجديد.</p></div><div><i class="bi bi-bag-heart"></i><h3>تجربة تسوق</h3><p>تصفحي المنتجات وتفاصيلها في مكان واحد.</p></div></div><a class="dki-cta" href="{{ route('front.products') }}">استكشفي التشكيلة <i class="bi bi-arrow-left"></i></a>
@break
@case('faq')
@foreach(['كيف أتصفح المنتجات؟'=>'من صفحة الأقسام والمنتجات، اختاري القسم ثم عرض التفاصيل.','كيف أضيف قطعة للمفضلة؟'=>'اضغطي على القلب بجانب المنتج، ثم افتحي المفضلة من حسابك.','كيف أقدم طلبًا؟'=>'أضيفي المنتجات للسلة ثم انتقلي إلى إتمام الطلب.','أين أتابع طلبي؟'=>'من حسابك، افتحي طلباتي ثم تتبع الطلب.','كيف أغير كلمة المرور أو البريد؟'=>'من الإعدادات، افتحي الحساب والأمان.'] as $q=>$a)
<details class="dki-question"><summary>{{ $q }}<i class="bi bi-chevron-down"></i></summary><p>{{ $a }}</p></details>
@endforeach
@break
@case('privacy')
<section class="dki-policy-intro"><span class="dki-policy-orb"><i class="bi bi-shield-lock" aria-hidden="true"></i></span><div><span class="dki-draft">مسودة للمعاينة</span><h3>خصوصيتك محل اهتمامنا</h3><p>نوضح لكِ كيف يمكن استخدام معلوماتك خلال تجربة التسوق.</p></div></section>
<div class="dki-policy-grid">
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-person-lock" aria-hidden="true"></i></span><div><h3>بيانات الحساب</h3><p>الاسم والبريد الإلكتروني وأرقام التواصل والعناوين التي تضيفينها إلى حسابك.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-bag-check" aria-hidden="true"></i></span><div><h3>بيانات الطلبات</h3><p>تفاصيل المنتجات والكميات والعناوين وحالة الطلب لتسهيل التجهيز والمتابعة.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span><div><h3>معلومات الدفع</h3><p>تُستخدم معلومات الدفع اللازمة لتأكيد العملية وفق وسيلة الدفع المعتمدة.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-bell" aria-hidden="true"></i></span><div><h3>تفضيلات التواصل</h3><p>يمكن التحكم في إشعارات العروض والمنتجات الجديدة من إعدادات الحساب.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span><div><h3>حماية المعلومات</h3><p>تقتصر صلاحيات الاطلاع على البيانات على الأشخاص المخولين بحسب مهامهم.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-person-gear" aria-hidden="true"></i></span><div><h3>التحكم ببياناتك</h3><p>يمكن طلب تحديث المعلومات أو الاستفسار عن استخدامها عبر خدمة العملاء.</p></div></section>
</div>
<div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>محتوى تجريبي غير معتمد؛ تُحدد الشروط والتفاصيل النهائية من إدارة المتجر.</span></div>
@break
@case('terms')
<section class="dki-policy-intro"><span class="dki-policy-orb"><i class="bi bi-file-earmark-check" aria-hidden="true"></i></span><div><span class="dki-draft">مسودة للمعاينة</span><h3>تسوقي بكل وضوح</h3><p>تعرفي على القواعد المنظمة لتجربة الشراء والتعامل مع المتجر.</p></div></section>
<div class="dki-policy-grid">
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span><div><h3>الحساب الشخصي</h3><p>يُرجى إدخال بيانات صحيحة والمحافظة على سرية بيانات الدخول.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-gem" aria-hidden="true"></i></span><div><h3>المنتجات</h3><p>قد تختلف درجات الألوان قليلًا حسب إضاءة التصوير وإعدادات الشاشة.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-tag" aria-hidden="true"></i></span><div><h3>الأسعار والعروض</h3><p>يُعرض السعر والعملة المختارة قبل تأكيد الطلب، وتخضع العروض لمدة توفرها.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-bag-check" aria-hidden="true"></i></span><div><h3>تأكيد الطلب</h3><p>تُراجع الكميات والتوفر وبيانات الطلب قبل التجهيز.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span><div><h3>الدفع</h3><p>يُختار أسلوب الدفع المتاح عند إتمام الطلب، وتُراجع عملية الدفع قبل الاعتماد.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span><div><h3>الإلغاء والتعديلات</h3><p>تُراجع طلبات الإلغاء أو التعديل وفق حالة الطلب وسياسة المتجر.</p></div></section>
</div>
<div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>محتوى تجريبي غير معتمد؛ تُحدد الشروط والتفاصيل النهائية من إدارة المتجر.</span></div>
@break
@case('shipping')
<section class="dki-policy-intro"><span class="dki-policy-orb"><i class="bi bi-truck" aria-hidden="true"></i></span><div><span class="dki-draft">مسودة للمعاينة</span><h3>من دار الكردي إلى بابك</h3><p>تجربة توصيل مرتبة من لحظة تأكيد الطلب حتى الاستلام.</p></div></section>
<div class="dki-steps" aria-label="مراحل الإجراء"><div><span class="dki-step-icon"><i class="bi bi-bag-check" aria-hidden="true"></i></span><small>01</small><strong>تأكيد الطلب</strong></div><div><span class="dki-step-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><small>02</small><strong>التجهيز</strong></div><div><span class="dki-step-icon"><i class="bi bi-truck" aria-hidden="true"></i></span><small>03</small><strong>الشحن</strong></div><div><span class="dki-step-icon"><i class="bi bi-house-check" aria-hidden="true"></i></span><small>04</small><strong>الاستلام</strong></div></div>
<div class="dki-policy-grid">
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><div><h3>مناطق التوصيل</h3><p data-dk-fulfillment="regions">تُحدد مناطق التوصيل حسب توفر الخدمة عند إتمام الطلب.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-clock" aria-hidden="true"></i></span><div><h3>مدة التوصيل</h3><p>مثال: من يوم إلى ثلاثة أيام داخل المدينة، ومن ثلاثة إلى سبعة أيام للمحافظات الأخرى.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span><div><h3>تكلفة الشحن</h3><p data-dk-fulfillment="fees">رسوم التوصيل تُحدد حسب المحافظة والمنطقة عند إتمام الطلب، والاستلام من المتجر مجانًا عند توفره.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><div><h3>تغليف القطع</h3><p>تُجهز القطع داخل عبوات مناسبة للمحافظة عليها أثناء النقل.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-pin-map" aria-hidden="true"></i></span><div><h3>عنوان الاستلام</h3><p data-dk-fulfillment="pickup">راجعي عنوان التوصيل ورقم التواصل قبل تأكيد الطلب.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-headset" aria-hidden="true"></i></span><div><h3>متابعة الشحنة</h3><p>يمكن متابعة حالة الطلب من حسابك والتواصل مع خدمة العملاء عند الحاجة.</p></div></section>
</div>
<div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>محتوى تجريبي غير معتمد؛ تُحدد الشروط والتفاصيل النهائية من إدارة المتجر.</span></div>
@break
@case('returns')
<section class="dki-policy-intro"><span class="dki-policy-orb"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span><div><span class="dki-draft">مسودة للمعاينة</span><h3>رضاكِ يهمنا</h3><p>تعرفي على خطوات وشروط طلب الاستبدال أو الاسترجاع.</p></div></section>
<div class="dki-steps" aria-label="مراحل الإجراء"><div><span class="dki-step-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span><small>01</small><strong>تقديم الطلب</strong></div><div><span class="dki-step-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span><small>02</small><strong>المراجعة</strong></div><div><span class="dki-step-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><small>03</small><strong>تسليم القطعة</strong></div><div><span class="dki-step-icon"><i class="bi bi-check-circle" aria-hidden="true"></i></span><small>04</small><strong>إتمام الإجراء</strong></div></div>
<div class="dki-policy-grid">
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span><div><h3>مدة تقديم الطلب</h3><p>مثال: خلال سبعة أيام من الاستلام، وفق الشروط المعتمدة لاحقًا.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-box2-heart" aria-hidden="true"></i></span><div><h3>حالة القطعة</h3><p>مثال: أن تكون القطعة غير مستخدمة ومعها التغليف الأصلي.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-exclamation-diamond" aria-hidden="true"></i></span><div><h3>قطعة تالفة أو مختلفة</h3><p>احتفظي بصور القطعة والتغليف ورقم الطلب عند التواصل مع المتجر.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-earbuds" aria-hidden="true"></i></span><div><h3>الاستثناءات</h3><p>قد تخضع بعض القطع الشخصية لشروط خاصة لأسباب صحية، وفق السياسة النهائية.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span><div><h3>استرداد المبلغ</h3><p>مثال: بعد قبول الطلب وفحص القطعة، تُراجع وسيلة رد المبلغ والمدة.</p></div></section>
<section class="dki-policy-card"><span class="dki-card-icon"><i class="bi bi-truck" aria-hidden="true"></i></span><div><h3>رسوم الإرجاع</h3><p>تُحدد المسؤولية عن رسوم النقل حسب سبب الإرجاع والسياسة المعتمدة.</p></div></section>
</div>
<div class="dki-policy-foot"><i class="bi bi-info-circle" aria-hidden="true"></i><span>محتوى تجريبي غير معتمد؛ تُحدد الشروط والتفاصيل النهائية من إدارة المتجر.</span></div>
@break
@endswitch
</article>
</main>
@endsection
@section('page_footer')
@include('front.home.footer')
@endsection
@push('styles')
<style>{!! file_get_contents(resource_path('css/front/home/footer.css')) !!}</style>
<style>{!! file_get_contents(resource_path('css/front/info/store-info.css')) !!}</style>
@endpush
@push('scripts')
<script>{!! file_get_contents(resource_path('js/front/home/footer.js')) !!}</script>
<script>{!! file_get_contents(resource_path('js/front/info/store-info.js')) !!}</script>
@endpush

@push('scripts')
<script>{!! file_get_contents(resource_path('js/front/info/pages-preview.js')) !!}</script>
@endpush
