@extends('layouts.customer')
@section('title', ['profile'=>'الملف الشخصي','orders'=>'طلباتي','favorites'=>'المفضلة','settings'=>'الإعدادات'][$section])
@section('content')
<div class="dka-hero"><div><small>✦ المساحة الشخصية</small><h1>@yield('title')</h1><p>لمساتكِ الخاصة، في عالم دار الكردي.</p></div><div class="dka-jewel" aria-hidden="true"><i class="bi bi-{{ ['profile'=>'person','orders'=>'box-seam','favorites'=>'heart','settings'=>'gear'][$section] }}"></i></div></div>
<div class="dka-preview"><i class="bi bi-info-circle"></i> واجهة تجريبية محلية — الحساب الحقيقي وحماية بياناته عند ربط نظام الدخول.</div>
@if($section === 'profile')
<section class="dka-card"><div class="dka-profile-head"><div class="dka-avatar dka-avatar-large" data-dk-avatar><i class="bi bi-person"></i></div><div><h2>الملف الشخصي</h2><p>معاينة اسم وصورة الحساب في القالب الجديد.</p></div></div><form id="dkaProfile"><label>الاسم التجريبي<input name="name" maxlength="60" placeholder="اسم العرض" required></label><label>صورة شخصية (اختياري)<input name="photo" type="file" accept="image/png,image/jpeg,image/webp"></label><button class="dka-primary" type="submit">حفظ المعاينة</button><p role="status" id="dkaStatus"></p></form></section>
@elseif($section === 'orders')
@include('front.customer.orders')
@elseif($section === 'favorites')
<section class="dka-card"><h2>المفضلة</h2><p>تصفحي قطعكِ المحفوظة من الكتالوج الحالي.</p><a class="dka-primary" href="{{ route('front.products',['mode'=>'favorites']) }}">عرض القطع المحفوظة <i class="bi bi-arrow-left"></i></a></section>
@else
<section class="dka-card"><h2>إعدادات الحساب</h2><p>إعدادات الأمان وكلمة المرور ستُربط بنظام الحساب الحقيقي لاحقًا.</p><button class="dka-primary" type="button" data-dk-logout><i class="bi bi-box-arrow-right"></i> تسجيل الخروج من المعاينة</button></section>
@endif
@endsection
