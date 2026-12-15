@extends('emails.layout')
@section('title','تأكيد البريد الإلكتروني الجديد')
@section('eyebrow','تحديث الحساب')
@section('content')
<p>لتأكيد تغيير بريدك الإلكتروني، استخدم الرمز التالي:</p>@include('emails.auth.code')
@endsection
