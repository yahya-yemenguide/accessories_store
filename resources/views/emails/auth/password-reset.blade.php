@extends('emails.layout')
@section('title','استعادة كلمة المرور')
@section('eyebrow','حماية حسابك')
@section('content')
<p>تلقينا طلبًا لاستعادة كلمة مرور حسابك.</p>@include('emails.auth.code')
@endsection
