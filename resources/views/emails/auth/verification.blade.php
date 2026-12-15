@extends('emails.layout')
@section('title','تأكيد بريدك الإلكتروني')
@section('eyebrow','توثيق الحساب')
@section('content')
<p>مرحبًا،</p><p>لإكمال إنشاء حسابك، نحتاج إلى التحقق من بريدك الإلكتروني.</p>@include('emails.auth.code')
@endsection
