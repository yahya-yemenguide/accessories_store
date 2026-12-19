@extends('layouts.customer')
@section('title', ['overview'=>'حسابي','profile'=>'الملف الشخصي','orders'=>'طلباتي','favorites'=>'المفضلة','chat'=>'المحادثات','settings'=>'الإعدادات'][$section])
@section('content')
@if(!in_array($section, ['overview','settings','chat']))
<div class="dka-hero"><div><h1>@yield('title')</h1></div><div class="dka-jewel" aria-hidden="true"><i class="bi bi-{{ ['profile'=>'person','orders'=>'box-seam','favorites'=>'heart'][$section] }}"></i></div></div>
@endif
@if($section === 'overview')
@include('front.customer.overview')
@elseif($section === 'profile')
@include('front.customer.profile')
@elseif($section === 'orders')
@include('front.customer.orders')
@elseif($section === 'favorites')
@include('front.customer.favorites')
@elseif($section === 'chat')
@include('front.customer.chat')
@else
@include('front.customer.settings.index')
@endif
@endsection
