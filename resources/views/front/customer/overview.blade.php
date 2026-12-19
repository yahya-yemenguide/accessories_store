@php
    $o=$overview;
    $panel=fn($section)=>route('front.customer.panel',['section'=>$section]);
    $stats=[
        ['orders','box-seam','كل طلباتي',$o['orders'],$panel('orders')],
        ['active','truck','طلبات جارية',$o['active'],$panel('orders')],
        ['favorites','heart','المفضلة',$o['favorites'],$panel('favorites')],
        ['messages','chat-dots','رسائل غير مقروءة',$o['messages'],$panel('chat')],
    ];
    $shortcuts=[
        ['cart3','حقيبة التسوق',route('front.cart'),'cart'],
        ['gem','تصفحي المتجر',route('front.products'),null],
        ['person','بياناتي الشخصية',$panel('profile'),null],
        ['geo-alt','عناويني',$panel('profile').'#dkpAddresses','addresses'],
        ['bell','الإشعارات',route('front.notifications'),'notifications'],
        ['gear','الإعدادات',$panel('settings'),null],
    ];
@endphp
<style data-dk-theme-style>{!! file_get_contents(resource_path('css/front/customer/customer-overview.css')) !!}</style>
<section class="dk-overview" aria-label="نظرة عامة على حسابك">
    <header class="dkov-welcome">
        <div class="dkov-welcome-body">
            <div class="dkov-avatar">
                @if($o['avatar'])<img src="{{ $o['avatar'] }}" alt="" width="78" height="78">@else<i class="bi bi-person" aria-hidden="true"></i>@endif
            </div>
            <div class="dkov-greeting"><small>{{ $o['greeting'] }} ✦</small><h1>أهلًا، {{ $o['name'] }}</h1><p>طلباتكِ ومفضلاتكِ وكل ما يخص تسوقكِ في مكان واحد.</p>
            <a class="dkov-edit" href="{{ $panel('profile') }}"><i class="bi bi-pencil-square"></i> تعديل بياناتي <i class="bi bi-arrow-left"></i></a></div>
        </div>
        <div class="dkov-completeness"><span>اكتمال الملف الشخصي</span><strong>{{ $o['complete'] }}%</strong><div class="dkov-progress" role="progressbar" aria-label="اكتمال الملف الشخصي" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $o['complete'] }}"><span style="width:{{ $o['complete'] }}%"></span></div><small>{{ $o['complete']===100?'بياناتكِ الأساسية مكتملة':'أكملي الاسم والهاتف وتأكيد البريد' }}</small></div>
        <i class="bi bi-gem dkov-watermark" aria-hidden="true"></i>
    </header>
    <div class="dkov-stats">
        @foreach($stats as [$key,$icon,$label,$number,$url])
        <a href="{{ $url }}" class="dkov-stat"><span class="dkov-icon"><i class="bi bi-{{ $icon }}"></i></span><div><strong data-dk-stat="{{ $key }}" data-dkov-count="{{ $number }}">{{ $number }}</strong><span>{{ $label }}</span></div><i class="bi bi-chevron-left dkov-next" aria-hidden="true"></i></a>
        @endforeach
    </div>
    @if($o['rejected'] || $o['complete']<100)
    <section class="dkov-attention"><h2><i class="bi bi-exclamation-circle"></i> يحتاج إلى انتباهكِ</h2>
        @if($o['rejected'])<a href="{{ route('front.customer.panel',['section'=>'orders','q'=>$o['rejected']]) }}"><i class="bi bi-wallet2"></i><span>حوالة تحتاج إلى تحديث في طلباتكِ</span><i class="bi bi-chevron-left"></i></a>@endif
        @if($o['complete']<100)<a href="{{ $panel('profile') }}"><i class="bi bi-person-check"></i><span>أكملي بياناتكِ الأساسية لتسهيل الطلب</span><i class="bi bi-chevron-left"></i></a>@endif
    </section>
    @endif
    <div class="dkov-columns">
        <section class="dkov-panel">
            <div class="dkov-panel-head"><h2><i class="bi bi-box-seam"></i> {{ $o['active']?'آخر طلب جارٍ':'آخر طلب' }}</h2><a href="{{ $panel('orders') }}">كل الطلبات <i class="bi bi-arrow-left"></i></a></div>
            @if($o['latest'])
                @php($last=$o['latest'])
                <div class="dkov-order">
                    <img src="{{ $last['image'] ?: \App\Services\Shared\System\StoreIdentity::current()['mark'] }}" alt="" width="76" height="76">
                    <div><strong dir="ltr">{{ $last['reference'] }}</strong><p>{{ $last['name'] }}</p><time>{{ \Illuminate\Support\Carbon::parse($last['created'])->format('Y/m/d') }}</time></div>
                    <span class="dkov-status">{{ $last['state'] }}</span>
                </div>
                <div class="dkov-order-summary"><span>الإجمالي <strong data-dar-money="{{ $last['total'] }}" data-dar-original>{{ number_format($last['total'],2) }} ر.ي</strong></span><span>الدفع <strong>{{ $last['payment'] }}</strong></span></div>
                <a class="dkov-primary" href="{{ route('front.customer.panel',['section'=>'orders','q'=>$last['reference']]) }}"><i class="bi bi-truck"></i> متابعة الطلب <i class="bi bi-arrow-left"></i></a>
            @else
                <div class="dkov-empty"><span class="dkov-icon"><i class="bi bi-bag-heart"></i></span><h3>رحلتكِ تبدأ بقطعة تحبينها</h3><p>لم تضيفي أي طلب بعد.</p><a class="dkov-primary" href="{{ route('front.products') }}">اكتشفي المنتجات <i class="bi bi-arrow-left"></i></a></div>
            @endif
        </section>
        <section class="dkov-panel">
            <div class="dkov-panel-head"><h2><i class="bi bi-grid"></i> اختصارات سريعة</h2></div>
            <div class="dkov-shortcuts">
            @foreach($shortcuts as [$icon,$label,$url,$count])
                <a href="{{ $url }}"><span class="dkov-icon"><i class="bi bi-{{ $icon }}"></i></span><span>{{ $label }}</span>@if($count!==null)<b @if($count==='cart') data-dk-dashboard-cart @endif>{{ $o[$count] }}</b>@endif</a>
            @endforeach
            </div>
        </section>
    </div>
</section>
<script>{!! file_get_contents(resource_path('js/front/customer/customer-overview.js')) !!}</script>
