@extends('emails.layout')
@section('title','تأكيد تسجيل الدخول')
@section('eyebrow','التحقق الأمني')
@section('content')
<p>يلزم تأكيد هويتك قبل متابعة تسجيل الدخول.</p>@include('emails.auth.code')
@endsection
