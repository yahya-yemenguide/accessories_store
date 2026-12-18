@extends('emails.layout')
@section('title','تم تغيير كلمة المرور')
@section('eyebrow','إشعار أمني')
@section('content')
<p>تم تغيير كلمة مرور حسابك.</p><p>إذا لم تكن أنت من أجرى التغيير، تواصل مع دعم {{ \App\Services\Shared\System\StoreIdentity::current()['name'] }} فورًا واستعد السيطرة على حسابك.</p>
@endsection
