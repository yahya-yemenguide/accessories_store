@extends('layouts.front')
@section('title','تفاصيل المنتج | دار الكردي')
@section('content')
@php($names=[1=>'أقراط فيونكة كريستال',2=>'عقد زهرة اللؤلؤ',3=>'ساعة ذهبية أنيقة',4=>'سوار الوردة الذهبية',5=>'أقراط زركون براقة',6=>'خاتم حجر لامع',7=>'قلادة قطرة الزركون'])
<section class="dkc-pending">
<img src="{{ asset('assets/images/front/products/featured-'.$id.'.webp') }}" alt="{{ $names[$id] }}">
<h1>{{ $names[$id] }}</h1>
<p>واجهة التفاصيل الكاملة قيد التجهيز.</p>
<a href="{{ route('front.products') }}">العودة للمنتجات</a>
</section>
@endsection
