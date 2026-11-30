@extends('layouts.customer')
@section('title', ['profile'=>'الملف الشخصي','orders'=>'طلباتي','favorites'=>'المفضلة','settings'=>'الإعدادات'][$section])
@section('content')
<div class="dka-hero"><div><small>✦ المساحة الشخصية</small><h1>@yield('title')</h1>@if(!in_array($section, ['favorites','orders','profile']))<p>لمساتكِ الخاصة، في عالم دار الكردي.</p>@endif</div><div class="dka-jewel" aria-hidden="true"><i class="bi bi-{{ ['profile'=>'person','orders'=>'box-seam','favorites'=>'heart','settings'=>'gear'][$section] }}"></i></div></div>
@if(!in_array($section, ['favorites','orders','profile']))<div class="dka-preview"><i class="bi bi-info-circle"></i> واجهة تجريبية محلية — الحساب الحقيقي وحماية بياناته عند ربط نظام الدخول.</div>@endif
@if($section === 'profile')
@include('front.customer.profile')
@elseif($section === 'orders')
@include('front.customer.orders')
@elseif($section === 'favorites')
@include('front.customer.favorites')
@else
<section class="dka-card"><h2>إعدادات الحساب</h2><p>إعدادات الأمان وكلمة المرور ستُربط بنظام الحساب الحقيقي لاحقًا.</p><button class="dka-primary" type="button" data-dk-logout><i class="bi bi-box-arrow-right"></i> تسجيل الخروج من المعاينة</button></section>
@endif
@endsection
